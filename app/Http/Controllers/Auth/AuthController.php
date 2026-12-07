<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\Auth\AuthService;
use App\Services\Invitation\InvitationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(Request $request): Response
    {
        return Inertia::render('auth/pages/AuthLogin', [
            'invitation' => $this->validInvitationToken($request->query('invitation')),
        ]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);
        $remember = (bool) ($request->validated()['remember'] ?? false);

        if (! AuthService::attempt($credentials, $remember)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // Pengguna yang masuk lewat tautan undangan dikembalikan ke halaman
        // undangan untuk menerima keanggotaan.
        $invitation = $this->validInvitationToken($request->input('invitation'));
        if ($invitation !== null) {
            return redirect()->route('invitations.show', ['token' => $invitation]);
        }

        if ($this->needsVerification($request->user())) {
            return to_route('verification.notice')
                ->with('success', 'Silakan verifikasi email Anda untuk membuka area sekolah.');
        }

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Berhasil masuk. Selamat datang kembali.');
    }

    public function showRegistration(Request $request): Response
    {
        $token = $this->validInvitationToken($request->query('invitation'));
        $invitation = $token !== null ? InvitationService::findValid($token) : null;

        return Inertia::render('auth/pages/AuthRegister', [
            'invitation' => $token,
            'invited_email' => $invitation?->email,
            'school_name' => $invitation?->school?->name,
            'role_label' => $invitation?->role->label(),
        ]);
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $token = $request->validated('invitation');
        $invitation = is_string($token) && $token !== '' ? InvitationService::findValid($token) : null;

        // Email akun baru harus sama dengan email undangan; dicek sebelum akun
        // dibuat supaya tidak tersisa akun yang tidak bisa menerima undangan.
        if ($invitation !== null && mb_strtolower($request->validated('email')) !== $invitation->email) {
            throw ValidationException::withMessages([
                'email' => 'Email harus sama dengan email undangan ('.$invitation->email.').',
            ]);
        }

        /** @var User $user */
        $user = AuthService::register($request->safe()->only(['name', 'email', 'password']));

        auth()->login($user);
        $request->session()->regenerate();

        if ($invitation !== null) {
            InvitationService::accept($invitation, $user);
            $request->session()->put('current_school_id', $invitation->school_id);
        }

        event(new Registered($user));

        if ($this->needsVerification($user)) {
            return to_route('verification.notice')
                ->with('success', 'Akun berhasil dibuat. Cek email untuk memverifikasi akun.');
        }

        return to_route('dashboard')->with('success', $invitation !== null
            ? 'Akun berhasil dibuat dan undangan diterima.'
            : 'Akun berhasil dibuat.');
    }

    public function logout(Request $request): RedirectResponse
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('success', 'Anda sudah keluar.');
    }

    private function validInvitationToken(mixed $token): ?string
    {
        if (! is_string($token) || $token === '' || InvitationService::findValid($token) === null) {
            return null;
        }

        return $token;
    }

    private function needsVerification(?User $user): bool
    {
        return (bool) config('auth.verification.required')
            && $user !== null
            && ! $user->hasVerifiedEmail();
    }
}
