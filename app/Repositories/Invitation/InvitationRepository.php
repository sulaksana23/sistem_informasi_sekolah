<?php

namespace App\Repositories\Invitation;

use App\Models\SchoolInvitation;
use Itmm\EasyRepository\Repository;

interface InvitationRepository extends Repository
{
    /** @return list<array<string, mixed>> */
    public function pendingForSchool(int $schoolId): array;

    /** @param array<string, mixed> $data */
    public function createInvitation(array $data): SchoolInvitation;

    public function deletePendingForEmail(int $schoolId, string $email): void;

    public function findValidByTokenHash(string $hash): ?SchoolInvitation;

    public function findInSchool(int $schoolId, int $id): ?SchoolInvitation;
}
