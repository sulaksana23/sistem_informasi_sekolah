<?php

namespace App\Services\Profile;

use App\Models\User;
use App\Repositories\User\UserRepository;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\Hash;
use Itmm\EasyRepository\Service;

/**
 * Profil akun milik user yang sedang login (bukan data sekolah). Hanya
 * mengubah akun diri sendiri; peran sekolah tetap dikelola admin.
 */
class ProfileServiceImplement extends Service
{
    public function __construct(protected UserRepository $mainRepository) {}

    public function page(User $user): array
    {
        return [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'memberships' => $this->mainRepository->membershipsOf($user->id),
            'active_school_id' => TenantContext::active()->schoolId(),
        ];
    }

    public function updateProfile(User $user, string $name, string $email): void
    {
        $data = ['name' => $name, 'email' => $email];
        if ($email !== $user->email) {
            $data['email_verified_at'] = null;
        }

        $this->mainRepository->updateAccount($user, $data);
    }

    public function updatePassword(User $user, string $password): void
    {
        $this->mainRepository->updateAccount($user, ['password' => Hash::make($password)]);
    }
}
