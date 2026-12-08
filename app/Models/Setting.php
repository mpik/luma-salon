<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'salon_name' => 'Luma Hair & Beauty',
        'tagline' => 'Hair, nails & skin care in the heart of Brooklyn',
        'address' => '214 Bedford Ave, Brooklyn, NY 11249',
        'phone' => '(718) 555-0142',
        'email' => 'hello@lumasalon.test',
        'currency' => 'USD',
        'currency_symbol' => '$',
        'tax_rate' => '0',
        'slot_interval_min' => '15',
        'min_lead_time_min' => '60',
        'max_advance_days' => '60',
        'cancel_limit_hours' => '12',
        'auto_confirm' => '1',
    ];

    /** Get one setting (cached for the request lifecycle + file cache). */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('settings.all', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings.all');
    }
}
