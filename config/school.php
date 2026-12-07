<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Undangan anggota sekolah
    |--------------------------------------------------------------------------
    |
    | Berapa hari tautan undangan tetap berlaku. Undangan yang kedaluwarsa
    | tidak dapat diterima dan harus dikirim ulang oleh admin sekolah.
    |
    */

    'invitation_expiry_days' => (int) env('SCHOOL_INVITATION_EXPIRY_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Cadangan basis data
    |--------------------------------------------------------------------------
    |
    | Dipakai perintah `php artisan school:backup` (dijadwalkan harian lewat
    | routes/console.php). `backup_keep` = jumlah berkas yang disimpan.
    |
    */

    'backup_path' => env('BACKUP_DIR', storage_path('backups')),
    'backup_keep' => (int) env('BACKUP_RETENTION', 14),
    'backup_enabled' => (bool) env('BACKUP_ENABLED', true),
    'backup_time' => env('BACKUP_TIME', '02:00'),

];
