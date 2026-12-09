<?php

namespace App\Http\Controllers;

use App\Services\DemoRefresher;
use App\Services\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * For shared hosting without cron (e.g. InfinityFree): a free external cron
 * service calls GET /cron/reminders?key=SECRET every hour.
 */
class CronController extends Controller
{
    public function reminders(Request $request, ReminderService $reminders, DemoRefresher $demo): JsonResponse
    {
        $key = (string) config('salon.cron_key');
        abort_if($key === '' || ! hash_equals($key, (string) $request->query('key')), 403);

        $shifted = $demo->refresh(); // no-op unless SALON_DEMO_MODE=true

        return response()->json(['sent' => $reminders->sendDue(), 'demo_shifted_days' => $shifted, 'at' => now()->toIso8601String()]);
    }
}
