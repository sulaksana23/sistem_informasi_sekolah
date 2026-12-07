<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menegakkan verifikasi email hanya bila diaktifkan lewat konfigurasi.
 *
 * Dibaca saat request (bukan saat registrasi route) supaya perilaku bisa
 * diubah per lingkungan tanpa mengubah daftar route, dan supaya test dapat
 * menyalakan kebijakan ini.
 */
class EnsureEmailIsVerifiedIfRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('auth.verification.required')) {
            return $next($request);
        }

        $user = $request->user();
        if ($user !== null && ! $user->hasVerifiedEmail()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Email belum diverifikasi.'], 403)
                : redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
