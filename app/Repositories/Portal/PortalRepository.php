<?php

namespace App\Repositories\Portal;

use App\Models\Student;
use Itmm\EasyRepository\Repository;

interface PortalRepository extends Repository
{
    public function studentForUser(int $userId): ?Student;

    /** @return array<string, mixed>|null */
    public function currentEnrollment(Student $student): ?array;

    /** @return array<string, int> */
    public function attendanceSummary(int $studentId, ?int $yearId): array;

    /** @return list<array<string, mixed>> */
    public function grades(int $studentId, ?int $yearId): array;

    /** @return list<array<string, mixed>> */
    public function schedule(?int $classId, ?int $yearId): array;
}
