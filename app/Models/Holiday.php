<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $table = 'closures';

    protected $fillable = ['closure_date', 'reason'];

    protected function casts(): array
    {
        return ['closure_date' => 'date'];
    }
}
