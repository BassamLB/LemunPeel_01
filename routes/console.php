<?php

use App\Services\PeriodManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('periods:renew', function (PeriodManager $periods) {
    $this->info($periods->renewAll().' new billing period(s) opened.');
})->purpose('Close ended billing periods and open the current one for each active client');

Schedule::command('periods:renew')->dailyAt('00:15');
