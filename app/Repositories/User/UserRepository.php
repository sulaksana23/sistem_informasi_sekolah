<?php

namespace App\Repositories\User;

use App\Models\User;
use Itmm\EasyRepository\Repository;

interface UserRepository extends Repository
{
    public function createAccount(array $data): User;

    public function updateAccount(User $user, array $data): User;

    /** @return list<array{school_id:int, school_name:string, role:string, role_label:string}> */
    public function membershipsOf(int $userId): array;
}
