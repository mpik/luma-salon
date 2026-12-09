<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the public demo looking "live": moves every demo date forward by whole
 * weeks (so weekdays and opening hours still line up) once the data gets old.
 * Pure SQL UPDATEs with DATE_ADD, run from the hourly cron URL.
 */
class DemoRefresher
{
    private const COLUMNS = [
        'bookings' => ['start_at', 'end_at', 'cancelled_at', 'created_at', 'updated_at'],
        'invoices' => ['issued_at', 'created_at', 'updated_at'],
        'payments' => ['paid_at', 'created_at', 'updated_at'],
        'staff_time_off' => ['start_at', 'end_at'],
        'customers' => ['created_at'],
        'email_logs' => ['sent_at', 'created_at'],
    ];

    public function refresh(): int
    {
        $anchor = Setting::get('demo_anchor_date');
        if (! config('salon.demo_mode') || ! $anchor) {
            return 0;
        }

        $days = (int) floor(CarbonImmutable::parse($anchor)->diffInDays(CarbonImmutable::today()) / 7) * 7;
        if ($days < 7) {
            return 0;
        }

        DB::transaction(function () use ($days, $anchor) {
            foreach (self::COLUMNS as $table => $columns) {
                $set = collect($columns)->map(fn ($c) => "`$c` = DATE_ADD(`$c`, INTERVAL $days DAY)")->implode(', ');
                DB::statement("UPDATE `$table` SET $set");
            }
            // Re-number invoices so INV-YYYYMM matches the new month
            // (two steps so the UNIQUE index never sees a temporary duplicate)
            DB::statement("UPDATE invoices SET invoice_no = CONCAT('TMP-', id)");
            DB::statement("UPDATE invoices SET invoice_no = CONCAT('INV-', DATE_FORMAT(issued_at, '%Y%m'), '-', LPAD(id, 5, '0'))");
            Setting::put(['demo_anchor_date' => CarbonImmutable::parse($anchor)->addDays($days)->toDateString()]);
        });

        return $days;
    }
}
