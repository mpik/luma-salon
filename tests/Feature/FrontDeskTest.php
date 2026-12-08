<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\Staff;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\SalonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontDeskTest extends TestCase
{
    use RefreshDatabase;

    private User $receptionist;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonSeeder::class);
        Carbon::setTestNow('2026-12-08 08:00:00'); // Tuesday morning
        $this->receptionist = User::where('role', 'receptionist')->first();
    }

    private function createBooking(): Booking
    {
        $this->actingAs($this->receptionist)->post('/admin/bookings', [
            'services' => [Service::where('name', 'Balayage')->value('id'), Service::where('name', 'Blowout')->value('id')],
            'staff_id' => Staff::where('name', 'Maya Chen')->value('id'),
            'date' => '2026-12-08', 'time' => '09:00',
            'name' => 'Walk In Wendy', 'phone' => '555 000 1111', 'source' => 'walk_in',
        ])->assertRedirect();

        return Booking::latest('id')->first();
    }

    public function test_receptionist_can_create_a_walk_in_booking(): void
    {
        $booking = $this->createBooking();

        $this->assertSame('walk_in', $booking->source);
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame(265.0, $booking->total());
        $this->assertSame('5550001111', $booking->customer->phone);
    }

    public function test_checkout_with_discount_and_split_payment_creates_a_paid_invoice_and_commission(): void
    {
        $booking = $this->createBooking();

        $this->post("/admin/bookings/{$booking->id}/checkout", [
            'items' => $booking->items->map(fn ($i) => ['service_id' => $i->service_id, 'description' => $i->service_name, 'unit_price' => $i->price, 'qty' => 1])->all(),
            'discount_type' => 'percent', 'discount_value' => 10,
            'payments' => [['method' => 'card', 'amount' => 200], ['method' => 'cash', 'amount' => 38.50]],
        ])->assertRedirect();

        $invoice = Invoice::with(['items', 'payments'])->first();
        $this->assertSame('238.50', $invoice->total);          // 265 - 10%
        $this->assertSame('paid', $invoice->status);
        $this->assertCount(2, $invoice->payments);
        $this->assertEquals(95.40, $invoice->items->sum('commission_amount')); // 40% of 238.50
        $this->assertSame('completed', $booking->fresh()->status);
        $this->assertMatchesRegularExpression('/^INV-\d{6}-0001$/', $invoice->invoice_no);
    }

    public function test_overpayment_is_rejected(): void
    {
        $booking = $this->createBooking();

        $this->post("/admin/bookings/{$booking->id}/checkout", [
            'items' => [['description' => 'Balayage', 'unit_price' => 220, 'qty' => 1]],
            'discount_type' => 'amount',
            'payments' => [['method' => 'cash', 'amount' => 500]],
        ])->assertSessionHasErrors('payments');

        $this->assertSame(0, Invoice::count());
    }

    public function test_stylist_only_sees_their_own_bookings(): void
    {
        $booking = $this->createBooking(); // Maya's booking
        $jordan = User::where('email', 'jordan@lumasalon.test')->first();
        $maya = User::where('email', 'maya@lumasalon.test')->first();

        $this->actingAs($jordan)->get("/admin/bookings/{$booking->id}")->assertForbidden();
        $this->actingAs($maya)->get("/admin/bookings/{$booking->id}")->assertOk();
        $this->actingAs($maya)->get('/admin/customers')->assertForbidden();
    }
}
