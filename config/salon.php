<?php

return [
    // Shows demo login shortcuts and the demo banner. Turn off for a real salon.
    'demo_mode' => env('SALON_DEMO_MODE', true),

    // Secret used by an external cron service to trigger the H-1 reminder emails
    // on hosts without cron (e.g. InfinityFree): GET /cron/reminders?key=...
    'cron_key' => env('SALON_CRON_KEY'),
];
