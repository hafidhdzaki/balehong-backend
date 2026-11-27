<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Token admin kedaluwarsa sesuai SANCTUM_TOKEN_EXPIRATION; baris kedaluwarsa dibersihkan tiap hari
// (butuh scheduler: `php artisan schedule:work` atau cron `schedule:run`).
Schedule::command('sanctum:prune-expired --hours=24')->daily();
