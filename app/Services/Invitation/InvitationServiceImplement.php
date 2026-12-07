<?php

namespace App\Services\Invitation;

use App\Enums\SchoolRole;
use App\Mail\SchoolInvitationMail;
use App\Models\SchoolInvitation;
use App\Models\SchoolMembership;
use App\Models\User;
use App\Repositories\Invitation\InvitationRepository;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Itmm\EasyRepository\Service;

/**
 * Undangan anggota sekolah. Admin mengirim undangan untuk email apa pun;
 * penerima membuka tautan, lalu masuk (atau mendaftar) dengan email yang sama
 * untuk menerima keanggotaan.
 */
class InvitationServiceImplement extends Service
{
    public function __construct(protected InvitationRepository $mainRepository) {}

    public function page(int $schoolId): array
    {
        return [
            'invitations' => $this->mainRepository->pendingForSchool($schoolId),
            'expiry_days' => (int) config('school.invitation_expiry_days', 7),
        ];
    }

    /**
     * @return array{invitation: SchoolInvitation, mailed: bool, token: string}
     */
    public function invite(int $schoolId, int $actorId, string $email, SchoolRole $role): array
    {
        $email = mb_strtolower(trim($email));

        $existingUser = User::query()->where('email', $email)->first();
        if ($existingUser !== null && SchoolMembership::query()
            ->where('school_id', $schoolId)->where('user_id', $existingUser->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Akun dengan email ini sudah menjadi anggota sekolah.']);
        }

        // Undangan lama untuk email yang sama diganti agar hanya satu tautan aktif.
        $this->mainRepository->deletePendingForEmail($schoolId, $email);

        $token = Str::random(48);
        $invitation = $this->mainRepository->createInvitation([
            'school_id' => $schoolId,
            'email' => $email,
            'role' => $role->value,
            'token' => SchoolInvitation::hashToken($token),
            'invited_by' => $actorId,
            'expires_at' => now()->addDays((int) config('school.invitation_expiry_days', 7)),
        ]);

        $mailed = true;
        try {
            Mail::to($email)->send(new SchoolInvitationMail($invitation->load('school', 'inviter'), $token));
        } catch (\Throwable $exception) {
            report($exception);
            $mailed = false;
        }

        return ['invitation' => $invitation, 'mailed' => $mailed, 'token' => $token];
    }

    public function revoke(int $schoolId, int $id): void
    {
        $invitation = $this->mainRepository->findInSchool($schoolId, $id);
        abort_if($invitation === null, 404);
        $invitation->delete();
    }

    public function findValid(string $token): ?SchoolInvitation
    {
        return $this->mainRepository->findValidByTokenHash(SchoolInvitation::hashToken($token));
    }

    /**
     * Terima undangan untuk akun yang sedang login. Email akun harus sama
     * dengan email undangan supaya tautan yang diteruskan tidak bisa dipakai
     * orang lain.
     */
    public function accept(SchoolInvitation $invitation, User $user): SchoolInvitation
    {
        if (mb_strtolower($user->email) !== $invitation->email) {
            throw ValidationException::withMessages([
                'invitation' => 'Undangan ini ditujukan untuk '.$invitation->email.'. Masuk dengan akun tersebut untuk menerimanya.',
            ]);
        }

        SchoolMembership::query()->firstOrCreate(
            ['school_id' => $invitation->school_id, 'user_id' => $user->id],
            ['role' => $invitation->role->value],
        );
        $invitation->forceFill(['accepted_at' => now()])->save();

        return $invitation;
    }

    /**
     * Terima undangan saat pendaftaran akun baru: email akun baru wajib sama
     * dengan email undangan.
     */
    public function acceptAfterRegister(string $token, User $user): ?SchoolInvitation
    {
        $invitation = $this->findValid($token);
        if ($invitation === null) {
            return null;
        }
        if (mb_strtolower($user->email) !== $invitation->email) {
            throw ValidationException::withMessages([
                'email' => 'Email harus sama dengan email undangan ('.$invitation->email.').',
            ]);
        }

        return $this->accept($invitation, $user);
    }
}
