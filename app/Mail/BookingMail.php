<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BookingMail extends Mailable
{
    use Queueable;

    public function __construct(public Booking $booking, public string $type)
    {
    }

    public function envelope(): Envelope
    {
        $salon = Setting::get('salon_name');
        $when = $this->booking->start_at->format('D, M j \a\t g:i A');

        return new Envelope(subject: match ($this->type) {
            'confirmation' => "Your appointment at {$salon} is booked: {$when}",
            'reminder' => "Reminder: see you tomorrow at {$this->booking->start_at->format('g:i A')}",
            'rescheduled' => "Your appointment was moved to {$when}",
            'cancelled' => "Your appointment on {$this->booking->start_at->format('M j')} was cancelled",
        });
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking', with: [
            'manageUrl' => route('booking.manage', $this->booking->manage_token),
        ]);
    }
}
