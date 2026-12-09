<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'completed', 'no_show', 'cancelled'];
    /** Statuses that occupy a time slot. */
    public const BLOCKING_STATUSES = ['pending', 'confirmed', 'completed'];

    protected $fillable = [
        'booking_code', 'customer_id', 'staff_id', 'start_at', 'end_at', 'status', 'source',
        'customer_note', 'manage_token', 'cancel_reason', 'cancelled_at', 'created_by',
    ];

    protected $hidden = ['manage_token'];

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function total(): float
    {
        return (float) $this->items->sum('price');
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'pending' => 'amber',
            'confirmed' => 'brand',
            'completed' => 'emerald',
            'no_show' => 'rose',
            'cancelled' => 'zinc',
        };
    }
}
