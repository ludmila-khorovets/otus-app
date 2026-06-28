<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:cache-calendar-warm-up')
    ->dailyAt('03:00')
    ->runInBackground();

Schedule::command('app:send-booking-reminders')->hourly();
