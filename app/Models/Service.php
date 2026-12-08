<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Service extends Model
{
    protected $fillable = [
        'category_id', 'name', 'description', 'duration_min', 'buffer_min', 'price', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'staff_services');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function durationLabel(): string
    {
        $h = intdiv($this->duration_min, 60);
        $m = $this->duration_min % 60;

        return trim(($h ? "{$h}h " : '').($m ? "{$m}m" : ''));
    }

    public function hasBookings(): bool
    {
        return BookingItem::where('service_id', $this->id)->exists();
    }
}
