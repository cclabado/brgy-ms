<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (config('backup.enabled')) {
    Schedule::command('bms:backup-database')
        ->dailyAt('02:00')
        ->withoutOverlapping(120)
        ->onOneServer();
}
