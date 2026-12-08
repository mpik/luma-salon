<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use App\Services\BookingService;
use App\Services\Notifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings, private Notifier $notifier)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Booking::STATUSES)],
            'staff' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'source' => ['nullable', Rule::in(['online', 'walk_in', 'phone'])],
        ]);

        $bookings = $this->scoped(Booking::query())
            ->with(['customer', 'staff', 'items'])
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(fn ($q) => $q
                ->where('booking_code', 'like', "%{$term}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['staff'] ?? null, fn ($q, $v) => $q->where('staff_id', $v))
            ->when($filters['source'] ?? null, fn ($q, $v) => $q->where('source', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('start_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('start_at', '<', date('Y-m-d', strtotime($v.' +1 day'))))
            ->orderByDesc('start_at')
            ->paginate(20)->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'filters' => $filters,
            'staff' => Staff::orderBy('sort_order')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->denyStylist();

        return view('admin.bookings.create', $this->wizardData());
    }

    public function store(Request $request): RedirectResponse
    {
        $this->denyStylist();
        $data = $request->validate([
            'services' => ['required', 'array', 'min:1'], 'services.*' => ['integer', 'exists:services,id'],
            'staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'date' => ['required', 'date'], 'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:100'], 'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'source' => ['required', Rule::in(['online', 'walk_in', 'phone'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $booking = $this->bookings->create(
                $data, $data['services'], $data['date'], $data['time'], $data['staff_id'] ?? null,
                $data['source'], $data['note'] ?? null, $request->user()->id, enforceNotice: false,
            );
        } catch (SlotUnavailableException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->notifier->bookingConfirmed($booking);

        return redirect()->route('admin.bookings.show', $booking)->with('success', "Booking {$booking->booking_code} created.");
    }

    public function show(Booking $booking): View
    {
        $this->authorizeView($booking);
        $booking->load(['customer', 'staff', 'items', 'invoice.payments', 'creator']);

        $history = $booking->customer->bookings()->with('items')->where('id', '!=', $booking->id)
            ->orderByDesc('start_at')->limit(5)->get();

        return view('admin.bookings.show', [
            'booking' => $booking,
            'history' => $history,
            'log' => AuditLog::with('user')->where('entity', 'Booking')->where('entity_id', $booking->id)->latest('created_at')->get(),
        ]);
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeView($booking);
        $data = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'completed', 'no_show', 'cancelled'])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        abort_if($booking->invoice && $booking->invoice->status === 'paid' && $data['status'] !== 'completed', 422, 'Paid bookings cannot change status.');

        if ($data['status'] === 'cancelled') {
            $this->bookings->cancel($booking, $data['reason'] ?? 'Cancelled by salon');
            $this->notifier->bookingCancelled($booking);
        } else {
            $from = $booking->status;
            $booking->update(['status' => $data['status']]);
            AuditLog::record('status_change', $booking, ['from' => $from, 'to' => $data['status']]);
        }

        return back()->with('success', 'Booking marked as '.str_replace('_', '-', $data['status']).'.');
    }

    public function editTime(Booking $booking): View
    {
        $this->denyStylist();
        abort_unless(in_array($booking->status, ['pending', 'confirmed']), 422);

        return view('admin.bookings.reschedule', ['booking' => $booking->load(['items', 'staff', 'customer'])] + $this->wizardData());
    }

    public function reschedule(Request $request, Booking $booking): RedirectResponse
    {
        $this->denyStylist();
        $data = $request->validate([
            'staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'date' => ['required', 'date'], 'time' => ['required', 'date_format:H:i'],
        ]);

        try {
            $booking = $this->bookings->reschedule($booking, $data['date'], $data['time'], $data['staff_id'] ?? null, enforceNotice: false);
        } catch (SlotUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }
        $this->notifier->bookingRescheduled($booking);

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'Booking moved to '.$booking->start_at->format('D, M j \a\t g:i A').'.');
    }

    private function wizardData(): array
    {
        $categories = ServiceCategory::with(['services' => fn ($q) => $q->active()])->orderBy('sort_order')->get();

        return [
            'categories' => $categories,
            'servicesJson' => $categories->flatMap->services->map(fn (Service $s) => [
                'id' => $s->id, 'name' => $s->name, 'price' => $s->price, 'duration' => $s->duration_min,
            ])->values(),
        ];
    }

    /** Stylists only ever see their own appointments. */
    private function scoped(Builder $query): Builder
    {
        $user = auth()->user();

        return $user->isStylist() ? $query->where('staff_id', $user->staff_id) : $query;
    }

    private function authorizeView(Booking $booking): void
    {
        $user = auth()->user();
        abort_if($user->isStylist() && $booking->staff_id !== $user->staff_id, 403);
    }

    private function denyStylist(): void
    {
        abort_if(auth()->user()->isStylist(), 403);
    }
}
