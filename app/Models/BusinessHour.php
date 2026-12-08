<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessHour extends Model
{
    protected $primaryKey = 'weekday';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['weekday', 'open_time', 'close_time', 'is_closed'];

    public const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    protected function casts(): array
    {
        return ['is_closed' => 'boolean'];
    }

    public function dayName(): string
    {
        return self::DAYS[$this->weekday];
    }
}
