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

];
