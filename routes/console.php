<?php

use Illuminate\Support\Facades\Schedule;

// On a server with cron: * * * * * php artisan schedule:run
Schedule::command('salon:send-reminders')->hourly();
