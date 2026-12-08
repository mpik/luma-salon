<?php

namespace App\Http\Controllers;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\BusinessHour;
use App\Models\GalleryImage;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\Staff;
use App\Models\Testimonial;
use App\Services\BookingService;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public website: landing page, online booking and self-service booking management.
 */
class SiteController extends Controller
{
    public function __construct(private BookingService $bookings, private Notifier $notifier)
    {
    }

    public function home(): View
    {
        return view('site.home', [
            'categories' => ServiceCategory::with(['services' => fn ($q) => $q->active()])->orderBy('sort_order')->get(),
            'team' => Staff::bookable()->get(),
            'testimonials' => Testimonial::where('is_published', true)->latest()->take(6)->get(),
            'gallery' => GalleryImage::orderBy('sort_order')->take(8)->get(),
            'hours' => BusinessHour::orderBy('weekday')->get(),
            'stats' => [
                'clients' => \App\Models\Customer::count(),
                'rating' => round((float) Testimonial::where('is_published', true)->avg('rating'), 1) ?: 5.0,
            ],
        ]);
    }

    public function book(Request $request): View
    {
        $categories = ServiceCategory::with(['services' => fn ($q) => $q->active()])->orderBy('sort_order')->get();

        return view('site.book', [
            'categories' => $categories,
            'servicesJson' => $categories->flatMap->services->map(fn (Service $s) => [
                'id' => $s->id, 'name' => $s->name, 'price' => $s->price, 'duration' => $s->duration_min,
            ])->values(),
            'preselected' => array_map('intval', (array) $request->query('service', [])),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'services' => ['required', 'array', 'min:1', 'max:5'], 'services.*' => ['integer', 'exists:services,id'],
            'staff_id' => ['nullable', 'integer', 'exists:staff,id'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'min:7', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'note' => ['nullable', 'string', 'max:500'],
            'website' => ['prohibited'], // honeypot: bots fill every field
        ]);

        try {
            $booking = $this->bookings->create($data, $data['services'], $data['date'], $data['time'], $data['staff_id'] ?? null, 'online', $data['note'] ?? null);
        } catch (SlotUnavailableException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->notifier->bookingConfirmed($booking);

        return redirect()->route('booking.manage', $booking->manage_token)->with('just_booked', true);
    }

    /** Customer self-service page reached from the secret link in every email. */
    public function manage(string $token): View
    {
        $booking = Booking::where('manage_token', $token)->with(['items', 'staff', 'customer'])->firstOrFail();

        return view('site.manage', [
            'booking' => $booking,
            'canChange' => $this->canChange($booking),
            'limit' => (int) Setting::get('cancel_limit_hours', 12),
        ]);
    }

    public function cancel(Request $request, string $token): RedirectResponse
    {
        $booking = Booking::where('manage_token', $token)->firstOrFail();
        abort_unless($this->canChange($booking), 403, 'This booking can no longer be changed online. Please call the salon.');

        $this->bookings->cancel($booking, $request->input('reason') ?: 'Cancelled by customer online');
        $this->notifier->bookingCancelled($booking);

        return back()->with('success', 'Your appointment has been cancelled.');
    }

    public function reschedule(Request $request, string $token): RedirectResponse
    {
        $booking = Booking::where('manage_token', $token)->with('items')->firstOrFail();
        abort_unless($this->canChange($booking), 403);
        $data = $request->validate(['date' => ['required', 'date', 'after_or_equal:today'], 'time' => ['required', 'date_format:H:i']]);

        try {
            $booking = $this->bookings->reschedule($booking, $data['date'], $data['time'], $booking->staff_id);
        } catch (SlotUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }
        $this->notifier->bookingRescheduled($booking);

        return back()->with('success', 'Done! Your appointment is now on '.$booking->start_at->format('l, F j \a\t g:i A').'.');
    }

    private function canChange(Booking $booking): bool
    {
        return in_array($booking->status, ['pending', 'confirmed'])
            && now()->addHours((int) Setting::get('cancel_limit_hours', 12))->lt($booking->start_at);
    }
}
