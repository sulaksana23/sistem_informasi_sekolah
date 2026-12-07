<?php

namespace App\Http\Controllers\Invitation;

use App\Http\Controllers\Controller;
use App\Services\Invitation\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman penerimaan undangan. Dapat dibuka tanpa login: tamu diarahkan
 * masuk atau mendaftar memakai email undangan.
 */
class InvitationAcceptanceController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $invitation = InvitationService::findValid($token);

        if ($invitation === null) {
            return Inertia::render('invitation/pages/InvitationInvalid');
        }

        $user = $request->user();

        return Inertia::render('invitation/pages/InvitationAccept', [
            'token' => $token,
            'school_name' => $invitation->school?->name,
            'email' => $invitation->email,
            'role_label' => $invitation->role->label(),
            'expires_at' => $invitation->expires_at?->format('Y-m-d H:i'),
            'authenticated' => $user !== null,
            'email_matches' => $user !== null && mb_strtolower($user->email) === $invitation->email,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = InvitationService::findValid($token);
        abort_if($invitation === null, 404);

        InvitationService::accept($invitation, $request->user());
        $request->session()->put('current_school_id', $invitation->school_id);

        return to_route('dashboard')
            ->with('success', 'Undangan diterima. Anda sekarang anggota '.($invitation->school?->name ?? 'sekolah').'.');
    }
}
