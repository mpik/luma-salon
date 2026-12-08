<?php

namespace App\Services;

use App\Exceptions\SlotUnavailableException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Staff;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(private AvailabilityService $availability)
    {
    }

    /**
     * Create a booking safely.
     *
     * Double-booking protection: inside one transaction we lock the stylist's row
     * (SELECT ... FOR UPDATE), so two customers booking the same stylist at the
     * same moment are processed one after another, then re-check the slot.
     *
     * @param  array{name:string, phone:string, email?:?string}  $customerData
     * @param  int|null  $staffId  null = "any available stylist"
     */
    public function create(
        array $customerData,
        array $serviceIds,
        string $date,
        string $time,
        ?int $staffId = null,
        string $source = 'online',
        ?string $note = null,
        ?int $createdBy = null,
        bool $enforceNotice = true,
    ): Booking {
        $services = Service::active()->whereIn('id', $serviceIds)->orderBy('sort_order')->get();
        if ($services->isEmpty()) {
            throw new SlotUnavailableException('Please choose at least one service.');
        }

        $slots = $this->availability->slotsForDate($date, $serviceIds, $staffId, null, $enforceNotice);
        $candidates = $slots[$time] ?? [];
        if (empty($candidates)) {
            throw new SlotUnavailableException('Sorry, that time is no longer available. Please pick another slot.');
        }

        $start = CarbonImmutable::parse("$date $time");
        $end = $start->addMinutes($this->availability->blockMinutes($services));

        return DB::transaction(function () use ($customerData, $services, $candidates, $start, $end, $source, $note, $createdBy) {
            $staffId = $this->pickStaff($candidates, $start);

            Staff::whereKey($staffId)->lockForUpdate()->first();
            if (! $this->availability->isFree($staffId, $start, $end)) {
                throw new SlotUnavailableException('Sorry, that time was just taken. Please pick another slot.');
            }

            $customer = $this->findOrCreateCustomer($customerData);

            $booking = Booking::create([
                'booking_code' => $this->uniqueCode(),
                'customer_id' => $customer->id,
                'staff_id' => $staffId,
                'start_at' => $start,
                'end_at' => $end,
                'status' => $source === 'online' && Setting::get('auto_confirm') !== '1' ? 'pending' : 'confirmed',
                'source' => $source,
                'customer_note' => $note,
                'manage_token' => Str::random(64),
                'created_by' => $createdBy,
            ]);

            foreach ($services as $service) {
                $booking->items()->create([
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'duration_min' => $service->duration_min,
                    'price' => $service->price,
                ]);
            }

            if ($createdBy) {
                AuditLog::record('create', $booking, ['code' => $booking->booking_code, 'source' => $source]);
            }

            return $booking->load(['items', 'staff', 'customer']);
        });
    }

    /**
     * Move a booking to a new time (and optionally another stylist).
     */
    public function reschedule(Booking $booking, string $date, string $time, ?int $staffId = null, bool $enforceNotice = true): Booking
    {
        $serviceIds = $booking->items->pluck('service_id')->all();
        $slots = $this->availability->slotsForDate($date, $serviceIds, $staffId, $booking->id, $enforceNotice);
        $candidates = $slots[$time] ?? [];
        if (empty($candidates)) {
            throw new SlotUnavailableException('That time is not available.');
        }

        $services = Service::whereIn('id', $serviceIds)->get();
        $start = CarbonImmutable::parse("$date $time");
        $end = $start->addMinutes($this->availability->blockMinutes($services));

        return DB::transaction(function () use ($booking, $candidates, $start, $end) {
            $staffId = in_array($booking->staff_id, $candidates) ? $booking->staff_id : $this->pickStaff($candidates, $start);
            Staff::whereKey($staffId)->lockForUpdate()->first();
            if (! $this->availability->isFree($staffId, $start, $end, $booking->id)) {
                throw new SlotUnavailableException('That time was just taken.');
            }

            $old = $booking->start_at->toDateTimeString();
            $booking->update(['staff_id' => $staffId, 'start_at' => $start, 'end_at' => $end]);
            AuditLog::record('reschedule', $booking, ['from' => $old, 'to' => $start->toDateTimeString()]);

            return $booking->fresh(['items', 'staff', 'customer']);
        });
    }

    public function cancel(Booking $booking, ?string $reason = null): void
    {
        $booking->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $reason]);
        AuditLog::record('cancel', $booking, ['reason' => $reason]);
    }

    /**
     * When the customer picks "any stylist", spread work evenly:
     * choose the candidate with the fewest active bookings that day.
     */
    private function pickStaff(array $candidates, CarbonImmutable $start): int
    {
        if (count($candidates) === 1) {
            return (int) $candidates[0];
        }

        $load = Booking::query()
            ->selectRaw('staff_id, COUNT(*) AS total')
            ->whereIn('staff_id', $candidates)
            ->whereIn('status', Booking::BLOCKING_STATUSES)
            ->whereDate('start_at', $start->toDateString())
            ->groupBy('staff_id')
            ->pluck('total', 'staff_id');

        return (int) collect($candidates)->sortBy(fn ($id) => $load[$id] ?? 0)->first();
    }

    private function findOrCreateCustomer(array $data): Customer
    {
        $phone = preg_replace('/[^\d+]/', '', $data['phone']);
        $customer = Customer::firstOrNew(['phone' => $phone]);
        $customer->name = $data['name'];
        if (! empty($data['email'])) {
            $customer->email = $data['email'];
        }
        $customer->save();

        return $customer;
    }

    private function uniqueCode(): string
    {
        do {
            // No 0/O/1/I to avoid confusion when read over the phone.
            $code = collect(range(1, 8))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
    }
}
