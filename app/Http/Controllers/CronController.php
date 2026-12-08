<?php

namespace App\Http\Controllers;

use App\Services\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * For shared hosting without cron (e.g. InfinityFree): a free external cron
 * service calls GET /cron/reminders?key=SECRET every hour.
 */
class CronController extends Controller
{
    public function reminders(Request $request, ReminderService $reminders): JsonResponse
    {
        $key = (string) config('salon.cron_key');
        abort_if($key === '' || ! hash_equals($key, (string) $request->query('key')), 403);

        return response()->json(['sent' => $reminders->sendDue(), 'at' => now()->toIso8601String()]);
    }
}
