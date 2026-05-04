<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Schedule::command('queries:sync')
    ->everyFiveMinutes()
    ->sendOutputTo(storage_path('logs/scheduler.log'));

// Har soatda bir marta (har soatning 28-daqiqasida)
Schedule::command('telegram:check-all')
    ->hourlyAt(39) // SCHEDULE_START_MINUTE qiymati
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/telegram-check-' . now()->format('Y-m-d') . '.log'));


Schedule::command('telegram:sync-finished')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/telegram-sync.log'));

// Schedule::command('app:check-status-atmen-all-queries')
//     ->dailyAt('12:20')
//     ->withoutOverlapping()
//     ->runInBackground()
//     ->sendOutputTo(storage_path('logs/check-status-atmen.log'));