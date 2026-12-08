<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BusinessHour;
use App\Models\Staff;
use App\Models\StaffTimeOff;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Day view: one column per stylist, bookings positioned by time.
 */
class CalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        $day = CarbonImmutable::parse($request->query('date', today()->toDateString()))->startOfDay();
        $user = $request->user();

        $staff = Staff::where('is_active', true)
            ->when($user->isStylist(), fn ($q) => $q->where('id', $user->staff_id))
            ->with(['schedules' => fn ($q) => $q->where('weekday', $day->dayOfWeek)])
            ->orderBy('sort_order')->get();

        $bookings = Booking::with(['customer', 'items'])
            ->whereIn('staff_id', $staff->pluck('id'))
            ->where('status', '!=', 'cancelled')
            ->whereBetween('start_at', [$day, $day->endOfDay()])
            ->orderBy('start_at')->get()->groupBy('staff_id');

        $timeOff = StaffTimeOff::whereIn('staff_id', $staff->pluck('id'))
            ->where('start_at', '<', $day->addDay())->where('end_at', '>', $day)
            ->get()->groupBy('staff_id');

        // Visible range: salon hours (or 9-18 when closed), whole hours.
        $hours = BusinessHour::find($day->dayOfWeek);
        $open = $hours && ! $hours->is_closed ? (int) substr($hours->open_time, 0, 2) : 9;
        $close = $hours && ! $hours->is_closed ? (int) ceil(((int) substr($hours->close_time, 0, 2) * 60 + (int) substr($hours->close_time, 3, 2)) / 60) : 18;

        return view('admin.calendar', compact('day', 'staff', 'bookings', 'timeOff', 'open', 'close', 'hours'));
    }
}
