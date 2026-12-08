<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BusinessHour;
use App\Models\Holiday;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Staff;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Calculates which start times are free for a set of services on a given day.
 *
 * A slot is free for a stylist when:
 *  - the salon is open that day (opening hours + closure days),
 *  - the stylist works that day and can perform every selected service,
 *  - the whole block [start, start + duration + buffers] fits inside both
 *    the salon's hours and the stylist's shift,
 *  - it does not overlap another active booking or time off,
 *  - it respects the minimum notice and max-days-ahead rules.
 */
class AvailabilityService
{
    /**
     * Total minutes a booking blocks on the calendar (service time + cleanup buffers).
     */
    public function blockMinutes(Collection $services): int
    {
        return (int) $services->sum(fn (Service $s) => $s->duration_min + $s->buffer_min);
    }

    /**
     * Staff who can perform ALL of the given services.
     * Uses GROUP BY / HAVING so it is one query no matter how many services are picked.
     */
    public function eligibleStaff(array $serviceIds, ?int $onlyStaffId = null): Collection
    {
        $serviceIds = array_values(array_unique(array_map('intval', $serviceIds)));

        $staffIds = DB::table('staff_services')
            ->whereIn('service_id', $serviceIds)
            ->groupBy('staff_id')
            ->havingRaw('COUNT(DISTINCT service_id) = ?', [count($serviceIds)])
            ->pluck('staff_id');

        return Staff::bookable()
            ->whereIn('id', $staffIds)
            ->when($onlyStaffId, fn ($q) => $q->where('id', $onlyStaffId))
            ->get();
    }

    /**
     * Returns free slots for the day: [ '09:00' => [staffId, ...], '09:15' => [...], ... ]
     *
     * @param  int|null  $ignoreBookingId  booking being rescheduled (its own time is not a conflict)
     */
    public function slotsForDate(string $date, array $serviceIds, ?int $staffId = null, ?int $ignoreBookingId = null, bool $enforceNotice = true): array
    {
        $day = CarbonImmutable::parse($date)->startOfDay();
        $services = Service::active()->whereIn('id', $serviceIds)->get();
        if ($services->isEmpty() || $services->count() !== count(array_unique($serviceIds))) {
            return [];
        }

        if (! $this->salonIsOpen($day)) {
            return [];
        }

        $hours = BusinessHour::find($day->dayOfWeek);
        $length = $this->blockMinutes($services);
        $interval = max(5, (int) Setting::get('slot_interval_min', 15));
        $earliest = $enforceNotice ? CarbonImmutable::now()->addMinutes((int) Setting::get('min_lead_time_min', 60)) : null;

        if ($enforceNotice && $day->gt(CarbonImmutable::today()->addDays((int) Setting::get('max_advance_days', 60)))) {
            return [];
        }

        $staff = $this->eligibleStaff($serviceIds, $staffId)->load(['schedules' => fn ($q) => $q->where('weekday', $day->dayOfWeek)]);
        if ($staff->isEmpty()) {
            return [];
        }

        $busy = $this->busyIntervals($staff->pluck('id')->all(), $day, $ignoreBookingId);
        $salonOpen = $day->setTimeFromTimeString($hours->open_time);
        $salonClose = $day->setTimeFromTimeString($hours->close_time);

        $slots = [];
        foreach ($staff as $member) {
            foreach ($member->schedules as $shift) {
                // The usable window is the overlap of the shift and the salon's opening hours.
                $from = max($salonOpen, $day->setTimeFromTimeString($shift->start_time));
                $to = min($salonClose, $day->setTimeFromTimeString($shift->end_time));

                for ($start = $from; $start->addMinutes($length)->lte($to); $start = $start->addMinutes($interval)) {
                    if ($earliest && $start->lt($earliest)) {
                        continue;
                    }
                    $end = $start->addMinutes($length);
                    if (! $this->overlaps($busy[$member->id] ?? [], $start, $end)) {
                        $slots[$start->format('H:i')][] = $member->id;
                    }
                }
            }
        }
        ksort($slots);

        return $slots;
    }

    /**
     * Days in a range that have at least one free slot (used to grey out the date picker).
     */
    public function availableDates(string $from, int $days, array $serviceIds, ?int $staffId = null): array
    {
        $result = [];
        $start = CarbonImmutable::parse($from);
        for ($i = 0; $i < $days; $i++) {
            $date = $start->addDays($i)->toDateString();
            $result[$date] = ! empty($this->slotsForDate($date, $serviceIds, $staffId));
        }

        return $result;
    }

    public function salonIsOpen(CarbonImmutable $day): bool
    {
        $hours = BusinessHour::find($day->dayOfWeek);
        if (! $hours || $hours->is_closed || ! $hours->open_time || ! $hours->close_time) {
            return false;
        }

        return ! Holiday::whereDate('closure_date', $day->toDateString())->exists();
    }

    /**
     * Is this exact block free for this stylist? Used as the final check inside the booking transaction.
     */
    public function isFree(int $staffId, CarbonImmutable $start, CarbonImmutable $end, ?int $ignoreBookingId = null): bool
    {
        $bookingClash = Booking::query()
            ->where('staff_id', $staffId)
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->where('start_at', '<', $end)   // classic interval overlap test:
            ->where('end_at', '>', $start)   // A.start < B.end AND A.end > B.start
            ->exists();

        $timeOffClash = DB::table('staff_time_off')
            ->where('staff_id', $staffId)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->exists();

        return ! $bookingClash && ! $timeOffClash;
    }

    /**
     * All busy intervals (bookings + time off) for the given staff on one day, in a single UNION query.
     *
     * @return array<int, array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>>
     */
    private function busyIntervals(array $staffIds, CarbonImmutable $day, ?int $ignoreBookingId): array
    {
        $dayStart = $day->toDateTimeString();
        $dayEnd = $day->addDay()->toDateTimeString();

        $bookings = DB::table('bookings')
            ->select('staff_id', 'start_at', 'end_at')
            ->whereIn('staff_id', $staffIds)
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->where('start_at', '<', $dayEnd)
            ->where('end_at', '>', $dayStart);

        $rows = DB::table('staff_time_off')
            ->select('staff_id', 'start_at', 'end_at')
            ->whereIn('staff_id', $staffIds)
            ->where('start_at', '<', $dayEnd)
            ->where('end_at', '>', $dayStart)
            ->unionAll($bookings)
            ->get();

        $busy = [];
        foreach ($rows as $row) {
            $busy[$row->staff_id][] = [CarbonImmutable::parse($row->start_at), CarbonImmutable::parse($row->end_at)];
        }

        return $busy;
    }

    private function overlaps(array $intervals, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        foreach ($intervals as [$busyStart, $busyEnd]) {
            if ($start->lt($busyEnd) && $end->gt($busyStart)) {
                return true;
            }
        }

        return false;
    }
}
