<?php

use App\Models\DemoRegistrationRequest;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('agenda:remind')->hourly();

Schedule::call(function () {
    DemoRegistrationRequest::query()
        ->where('status', 'pending')
        ->where('expires_at', '<=', now())
        ->delete();
})->daily();
