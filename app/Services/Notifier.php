<?php

namespace App\Services;

use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\EmailLog;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends booking emails and records every attempt in email_logs.
 * Mail is sent synchronously (no queue worker on shared hosting); a failure
 * never breaks the booking itself, it is just logged as "failed".
 */
class Notifier
{
    public function bookingConfirmed(Booking $booking): void
    {
        $this->send($booking, 'confirmation');
    }

    public function bookingRescheduled(Booking $booking): void
    {
        $this->send($booking, 'rescheduled');
    }

    public function bookingCancelled(Booking $booking): void
    {
        $this->send($booking, 'cancelled');
    }

    public function reminder(Booking $booking): void
    {
        $this->send($booking, 'reminder');
    }

    private function send(Booking $booking, string $type): void
    {
        $booking->loadMissing(['customer', 'staff', 'items']);
        $email = $booking->customer->email;
        if (! $email) {
            return;
        }

        $log = EmailLog::create(['booking_id' => $booking->id, 'type' => $type, 'to_email' => $email, 'status' => 'queued']);

        try {
            Mail::to($email, $booking->customer->name)->send(new BookingMail($booking, $type));
            $log->update(['status' => 'sent', 'sent_at' => now()]);
        } catch (Throwable $e) {
            report($e);
            $log->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 250)]);
        }
    }
}
