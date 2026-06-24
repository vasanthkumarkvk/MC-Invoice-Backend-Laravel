<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

use App\Models\OtpVerification;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    OtpVerification::where('expires_at', '<', now())->delete();
})->everyMinute();


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
