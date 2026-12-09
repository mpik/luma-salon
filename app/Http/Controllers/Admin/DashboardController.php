<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $mine = fn ($q) => $user->isStylist() ? $q->where('staff_id', $user->staff_id) : $q;

        $today = $mine(Booking::with(['customer', 'staff', 'items', 'invoice'])
            ->whereDate('start_at', today())
            ->where('status', '!=', 'cancelled'))
            ->orderBy('start_at')->get();

        $data = [
            'today' => $today,
            'next' => $today->first(fn ($b) => $b->start_at->isFuture() && in_array($b->status, ['pending', 'confirmed'])),
            'pending' => $mine(Booking::where('status', 'pending')->where('start_at', '>', now()))->count(),
            'upcomingWeek' => $mine(Booking::whereIn('status', ['pending', 'confirmed'])->whereBetween('start_at', [now(), now()->addDays(7)]))->count(),
        ];

        if (! $user->isStylist()) {
            $data['collectedToday'] = (float) Payment::whereDate('paid_at', today())->sum('amount');
            $data['expectedToday'] = (float) DB::table('booking_items')
                ->join('bookings', 'bookings.id', '=', 'booking_items.booking_id')
                ->whereDate('bookings.start_at', today())
                ->whereIn('bookings.status', ['pending', 'confirmed', 'completed'])
                ->sum('booking_items.price');
            $data['unpaid'] = DB::table('invoices')->where('status', 'unpaid')->count();
        }

        if ($user->isOwner()) {
            $report = ReportService::range(today()->subDays(29)->toDateString(), today()->toDateString());
            $data['kpis'] = $report->kpis();
            $data['previous'] = $report->previous()->kpis();
            $data['revenue'] = $report->revenueSeries();
            $data['staffPerf'] = $report->staffPerformance();
        }

        return view('admin.dashboard', $data);
    }
}
