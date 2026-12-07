<?php

namespace App\Repositories\Invitation;

use App\Models\SchoolInvitation;
use Itmm\EasyRepository\Implementations\Eloquent;

class InvitationRepositoryImplement extends Eloquent implements InvitationRepository
{
    public function __construct(protected SchoolInvitation $model) {}

    public function pendingForSchool(int $schoolId): array
    {
        return SchoolInvitation::query()
            ->with('inviter:id,name')
            ->where('school_id', $schoolId)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->get()
            ->map(fn (SchoolInvitation $row) => [
                'id' => $row->id,
                'email' => $row->email,
                'role' => $row->role->value,
                'role_label' => $row->role->label(),
                'invited_by' => $row->inviter?->name,
                'expires_at' => $row->expires_at?->format('Y-m-d H:i'),
            ])->all();
    }

    public function createInvitation(array $data): SchoolInvitation
    {
        return SchoolInvitation::query()->create($data);
    }

    public function deletePendingForEmail(int $schoolId, string $email): void
    {
        SchoolInvitation::query()
            ->where('school_id', $schoolId)
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->delete();
    }

    public function findValidByTokenHash(string $hash): ?SchoolInvitation
    {
        return SchoolInvitation::query()
            ->with('school:id,name')
            ->where('token', $hash)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function findInSchool(int $schoolId, int $id): ?SchoolInvitation
    {
        return SchoolInvitation::query()->where('school_id', $schoolId)->whereKey($id)->first();
    }
}
