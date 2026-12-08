<?php

namespace Tests\Feature;

use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\Holiday;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Staff;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Carbon\Carbon;
use Database\Seeders\SalonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingEngineTest extends TestCase
{
    use RefreshDatabase;

    private AvailabilityService $availability;
    private BookingService $bookings;
    private string $tuesday;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonSeeder::class);
        // Freeze "now" on a Monday so next Tuesday is bookable without notice issues.
        Carbon::setTestNow('2026-12-07 08:00:00');
        $this->tuesday = '2026-12-08';
        $this->availability = app(AvailabilityService::class);
        $this->bookings = app(BookingService::class);
    }

    private function service(string $name): Service
    {
        return Service::where('name', $name)->firstOrFail();
    }

    private function staff(string $name): Staff
    {
        return Staff::where('name', $name)->firstOrFail();
    }

    public function test_only_staff_who_can_do_every_selected_service_are_eligible(): void
    {
        $ids = [$this->service('Gel Manicure')->id, $this->service('Signature Facial')->id];

        $names = $this->availability->eligibleStaff($ids)->pluck('name')->all();

        $this->assertSame(['Sofia Martins'], $names);
    }

    public function test_slots_stay_inside_the_stylists_shift_and_salon_hours(): void
    {
        $maya = $this->staff('Maya Chen'); // Tuesday 09:00-17:00
        $haircut = $this->service("Women's Haircut & Style"); // 60 + 10 buffer = 70 min

        $slots = $this->availability->slotsForDate($this->tuesday, [$haircut->id], $maya->id);

        $this->assertSame('09:00', array_key_first($slots));
        $this->assertSame('15:45', array_key_last($slots)); // 15:45 + 70m = 16:55 <= 17:00
    }

    public function test_no_slots_on_a_closed_day_or_holiday(): void
    {
        $id = $this->service("Men's Haircut")->id;

        $this->assertEmpty($this->availability->slotsForDate('2026-12-14', [$id])); // Monday: salon closed

        Holiday::create(['closure_date' => '2026-12-08', 'reason' => 'Staff training']);
        $this->assertEmpty($this->availability->slotsForDate($this->tuesday, [$id]));
    }

    public function test_a_booking_blocks_overlapping_slots_for_that_stylist_only(): void
    {
        $maya = $this->staff('Maya Chen');
        $cut = $this->service("Men's Haircut"); // 30 + 5 = 35 min

        $this->bookings->create(['name' => 'Ann', 'phone' => '5550001'], [$cut->id], $this->tuesday, '10:00', $maya->id);

        $slots = $this->availability->slotsForDate($this->tuesday, [$cut->id], $maya->id);
        $this->assertArrayNotHasKey('10:00', $slots);
        $this->assertArrayNotHasKey('09:30', $slots); // 09:30-10:05 would overlap
        $this->assertArrayHasKey('09:15', $slots);    // 09:15-09:50 is fine
        $this->assertArrayHasKey('10:45', $slots);    // after 10:35

        $any = $this->availability->slotsForDate($this->tuesday, [$cut->id]);
        $this->assertNotContains($maya->id, $any['10:00']);
        $this->assertNotEmpty($any['10:00']); // other stylists still free
    }

    public function test_double_booking_the_same_slot_is_rejected(): void
    {
        $maya = $this->staff('Maya Chen');
        $cut = $this->service("Men's Haircut");
        $this->bookings->create(['name' => 'Ann', 'phone' => '5550001'], [$cut->id], $this->tuesday, '11:00', $maya->id);

        $this->expectException(SlotUnavailableException::class);
        $this->bookings->create(['name' => 'Ben', 'phone' => '5550002'], [$cut->id], $this->tuesday, '11:00', $maya->id);
    }

    public function test_time_off_blocks_slots(): void
    {
        $maya = $this->staff('Maya Chen');
        $maya->timeOff()->create(['start_at' => "{$this->tuesday} 12:00", 'end_at' => "{$this->tuesday} 14:00", 'reason' => 'Dentist']);

        $slots = $this->availability->slotsForDate($this->tuesday, [$this->service("Men's Haircut")->id], $maya->id);

        $this->assertArrayNotHasKey('12:30', $slots);
        $this->assertArrayHasKey('14:00', $slots);
    }

    public function test_cancelled_bookings_free_the_slot_again(): void
    {
        $maya = $this->staff('Maya Chen');
        $cut = $this->service("Men's Haircut");
        $booking = $this->bookings->create(['name' => 'Ann', 'phone' => '5550001'], [$cut->id], $this->tuesday, '10:00', $maya->id);

        $this->bookings->cancel($booking, 'Changed plans');

        $this->assertArrayHasKey('10:00', $this->availability->slotsForDate($this->tuesday, [$cut->id], $maya->id));
    }

    public function test_any_stylist_spreads_bookings_across_the_team(): void
    {
        $cut = $this->service("Men's Haircut");
        $first = $this->bookings->create(['name' => 'Ann', 'phone' => '5550001'], [$cut->id], $this->tuesday, '15:00');
        $second = $this->bookings->create(['name' => 'Ben', 'phone' => '5550002'], [$cut->id], $this->tuesday, '15:00');

        $this->assertNotSame($first->staff_id, $second->staff_id);
    }

    public function test_multiple_services_add_up_and_snapshot_prices(): void
    {
        $ids = [$this->service('Full Color')->id, $this->service('Blowout')->id]; // 120+15 + 45+5 = 185 min
        $booking = $this->bookings->create(['name' => 'Cara', 'phone' => '5550003', 'email' => 'cara@example.com'], $ids, $this->tuesday, '09:00', $this->staff('Maya Chen')->id);

        $this->assertSame('12:05', $booking->end_at->format('H:i'));
        $this->assertSame(185.0, $booking->total());

        $this->service('Full Color')->update(['price' => 999]);
        $this->assertSame(185.0, $booking->fresh()->total()); // price snapshot unchanged
    }

    public function test_minimum_notice_is_enforced(): void
    {
        Carbon::setTestNow("{$this->tuesday} 10:20:00"); // 60 min notice -> first slot 11:30
        $slots = $this->availability->slotsForDate($this->tuesday, [$this->service("Men's Haircut")->id], $this->staff('Maya Chen')->id);

        $this->assertSame('11:30', array_key_first($slots));
    }

    public function test_reschedule_moves_the_booking_and_ignores_its_own_old_slot(): void
    {
        $maya = $this->staff('Maya Chen');
        $cut = $this->service("Men's Haircut");
        $booking = $this->bookings->create(['name' => 'Ann', 'phone' => '5550001'], [$cut->id], $this->tuesday, '10:00', $maya->id);

        $moved = $this->bookings->reschedule($booking, $this->tuesday, '10:15', $maya->id);

        $this->assertSame('10:15', $moved->start_at->format('H:i'));
        $this->assertSame(1, Booking::count());
    }

    public function test_pending_status_when_auto_confirm_is_off(): void
    {
        Setting::put(['auto_confirm' => '0']);
        $booking = $this->bookings->create(['name' => 'Ann', 'phone' => '5550001'], [$this->service("Men's Haircut")->id], $this->tuesday, '10:00');

        $this->assertSame('pending', $booking->status);
    }
}
