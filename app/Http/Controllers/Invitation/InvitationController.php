<?php

namespace App\Http\Controllers\Invitation;

use App\Enums\SchoolRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invitation\StoreInvitationRequest;
use App\Services\Invitation\InvitationService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Undangan anggota dari halaman Anggota Sekolah (admin sekolah aktif).
 */
class InvitationController extends Controller
{
    public function store(StoreInvitationRequest $request): RedirectResponse
    {
        $result = InvitationService::invite(
            TenantContext::active()->requireSchoolId(),
            $request->user()->id,
            $request->validated('email'),
            SchoolRole::from($request->validated('role')),
        );

        return to_route('school.members.index')
            ->with($result['mailed'] ? 'success' : 'error', $result['mailed']
                ? 'Undangan dikirim ke '.$request->validated('email').'.'
                : 'Undangan dibuat, tetapi email gagal dikirim. Periksa konfigurasi mailer lalu kirim ulang.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        InvitationService::revoke(TenantContext::active()->requireSchoolId(), $id);

        return to_route('school.members.index')->with('success', 'Undangan dibatalkan.');
    }
}
