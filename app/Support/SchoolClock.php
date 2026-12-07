<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Tanggal "hari ini" menurut jam operasional sekolah, bukan jam server.
 *
 * Aplikasi menyimpan timestamp dalam UTC (config/app.php `timezone`), tetapi
 * absensi dan tanggal asesmen adalah tanggal kalender lokal. Memakai
 * `now()->toDateString()` membuat sekolah WIB (UTC+7) menolak tanggal hari ini
 * antara pukul 00:00-07:00 karena di UTC masih tanggal kemarin.
 */
final class SchoolClock
{
    public static function timezone(): string
    {
        return (string) config('app.business_timezone', 'Asia/Jakarta');
    }

    public static function now(): CarbonInterface
    {
        return CarbonImmutable::now(self::timezone());
    }

    /** Tanggal operasional hari ini dalam format Y-m-d. */
    public static function today(): string
    {
        return self::now()->toDateString();
    }

    /**
     * Batas atas validasi `before_or_equal`, dinyatakan dalam zona aplikasi
     * (UTC) supaya input yang dikirim sebagai tanggal lokal tetap terbaca
     * dibandingkan dengan benar.
     */
    public static function endOfTodayForValidation(): CarbonInterface
    {
        return Carbon::now(self::timezone())->endOfDay()->setTimezone(config('app.timezone'));
    }
}
