<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hanya aktif bila deployment tidak memakai worker container.
if (config('finger.schedule_enabled')) {
    Schedule::command('finger:check')->everyMinute()->withoutOverlapping();
}
