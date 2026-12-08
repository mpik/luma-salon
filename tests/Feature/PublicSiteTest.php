<?php

namespace Tests\Feature;

use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\EmailLog;
use App\Models\Service;
use App\Services\ReminderService;
use Carbon\Carbon;
use Database\Seeders\SalonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SalonSeeder::class);
        Carbon::setTestNow('2026-12-07 08:00:00'); // Monday
        Mail::fake();
    }

    private function book(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/book', array_merge([
            'services' => [Service::where('name', "Men's Haircut")->value('id')],
            'date' => '2026-12-08', 'time' => '10:00',
            'name' => 'Sam Rivera', 'phone' => '555-123-4567', 'email' => 'sam@example.com',
        ], $overrides));
    }

    public function test_landing_and_booking_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Meet your stylists')->assertSee("Men's Haircut");
        $this->get('/book')->assertOk()->assertSee('Book an appointment');
    }

    public function test_customer_can_book_online_and_gets_a_confirmation_email(): void
    {
        $this->book()->assertRedirect();

        $booking = Booking::first();
        $this->assertSame('online', $booking->source);
        Mail::assertSent(BookingMail::class, fn ($m) => $m->type === 'confirmation' && $m->hasTo('sam@example.com'));
        $this->assertSame('sent', EmailLog::first()->status);
        $this->get("/booking/{$booking->manage_token}")->assertOk()->assertSee($booking->booking_code);
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->book(['website' => 'http://spam.example'])->assertSessionHasErrors('website');
        $this->assertSame(0, Booking::count());
    }

    public function test_customer_can_cancel_before_the_limit_but_not_after(): void
    {
        $this->book();
        $booking = Booking::first();

        Carbon::setTestNow('2026-12-08 08:00:00'); // 2h before, limit is 12h
        $this->post("/booking/{$booking->manage_token}/cancel")->assertForbidden();

        Carbon::setTestNow('2026-12-07 09:00:00');
        $this->post("/booking/{$booking->manage_token}/cancel")->assertRedirect();
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_reminders_are_sent_once_for_tomorrows_bookings(): void
    {
        $this->book();

        $this->assertSame(1, app(ReminderService::class)->sendDue());
        $this->assertSame(0, app(ReminderService::class)->sendDue()); // idempotent
    }

    public function test_cron_endpoint_requires_the_secret_key(): void
    {
        config(['salon.cron_key' => 'secret123']);

        $this->get('/cron/reminders?key=wrong')->assertForbidden();
        $this->get('/cron/reminders?key=secret123')->assertOk()->assertJsonStructure(['sent']);
    }
}
