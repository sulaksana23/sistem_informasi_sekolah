<?php

namespace App\Repositories\Enrollment;

use Itmm\EasyRepository\Repository;

interface EnrollmentRepository extends Repository
{
    public function relationData(?int $yearId = null): array;

    public function storeEnrollment(array $data): void;

    public function deleteEnrollment(int $id): bool;

    public function enrollmentInputsShareTenant(int $studentId, int $classId, int $yearId): bool;

    public function classAndYearShareTenant(int $classId, int $yearId): bool;
}
