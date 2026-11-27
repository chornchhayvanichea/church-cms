<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sanctum has no built-in schedule; without this expired rows accumulate forever.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
