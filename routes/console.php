<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cadangan harian. Aktifkan scheduler di server dengan satu baris cron:
//   * * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1
// atau jalankan `php artisan schedule:work` di container.
if (config('school.backup_enabled', true)) {
    Schedule::command('school:backup')->dailyAt(config('school.backup_time', '02:00'))
        ->withoutOverlapping()
        ->onOneServer();
}

// Menetapkan peran & keanggotaan sekolah dilakukan lewat perintah
// school:create-school dan school:assign-member (app/Console/Commands).
