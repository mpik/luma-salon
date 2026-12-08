<?php

namespace App\Services;

use App\Models\Booking;

class ReminderService
{
    public function __construct(private Notifier $notifier)
    {
    }

    /**
     * Send the H-1 reminder for every active booking starting tomorrow that
     * has not received one yet (NOT EXISTS against email_logs keeps it idempotent,
     * so the job can safely run every hour or be triggered by an external cron).
     */
    public function sendDue(): int
    {
        $bookings = Booking::with(['customer', 'staff', 'items'])
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereBetween('start_at', [now()->addDay()->startOfDay(), now()->addDay()->endOfDay()])
            ->whereHas('customer', fn ($q) => $q->whereNotNull('email'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('email_logs')
                ->whereColumn('email_logs.booking_id', 'bookings.id')
                ->where('email_logs.type', 'reminder')
                ->where('email_logs.status', 'sent'))
            ->get();

        foreach ($bookings as $booking) {
            $this->notifier->reminder($booking);
        }

        return $bookings->count();
    }
}
