<?php

use App\Models\Setting;

if (! function_exists('money')) {
    /** Format an amount with the salon's currency symbol, e.g. $1,250.00 */
    function money(float|int|string|null $amount, int $decimals = 2): string
    {
        return Setting::get('currency_symbol', '$').number_format((float) $amount, $decimals);
    }
}

if (! function_exists('minutes_label')) {
    /** 90 -> "1h 30m" */
    function minutes_label(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return trim(($h ? "{$h}h " : '').($m ? "{$m}m" : '')) ?: '0m';
    }
}
