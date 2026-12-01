<?php

namespace App\Repositories\User;

use App\Models\SchoolMembership;
use App\Models\User;
use Itmm\EasyRepository\Implementations\Eloquent;

class UserRepositoryImplement extends Eloquent implements UserRepository
{
    public function __construct(protected User $model) {}

    public function createAccount(array $data): User
    {
        return $this->model->newQuery()->create($data);
    }

    public function updateAccount(User $user, array $data): User
    {
        $user->forceFill($data)->save();

        return $user;
    }

    public function membershipsOf(int $userId): array
    {
        return SchoolMembership::query()
            ->with('school:id,name')
            ->where('user_id', $userId)
            ->orderBy('school_id')
            ->get(['id', 'school_id', 'user_id', 'role'])
            ->map(fn (SchoolMembership $membership) => [
                'school_id' => $membership->school_id,
                'school_name' => $membership->school?->name ?? '-',
                'role' => $membership->role->value,
                'role_label' => $membership->role->label(),
            ])
            ->values()
            ->all();
    }
}
