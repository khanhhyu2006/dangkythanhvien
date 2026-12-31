<?php

use App\Models\Campaign;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('campaigns:close-expired', function () {
    $closed = Campaign::where('status', 'open')
        ->whereNotNull('end_at')
        ->where('end_at', '<', now())
        ->update(['status' => 'closed']);

    $this->info("Đã đóng {$closed} chiến dịch quá hạn.");
})->purpose('Tự động đóng các chiến dịch đã quá hạn đăng ký');

Schedule::command('campaigns:close-expired')->hourly();
