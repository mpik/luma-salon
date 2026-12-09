<?php

namespace App\Console\Commands;

use App\Services\DemoRefresher;
use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'salon:send-reminders';

    protected $description = 'Email customers whose appointment is tomorrow (runs hourly, never sends twice)';

    public function handle(ReminderService $reminders, DemoRefresher $demo): int
    {
        $demo->refresh();
        $sent = $reminders->sendDue();
        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}
