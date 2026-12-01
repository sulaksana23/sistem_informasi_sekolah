<?php

namespace App\Repositories\Attendance;

use App\Models\User;
use Itmm\EasyRepository\Repository;

interface AttendanceRepository extends Repository
{
    public function catalogRecords(string $section): array;

    public function availableClasses(User $user, ?int $yearId = null): array;

    public function teacherCanAccess(User $user, int $classId, int $yearId, ?int $subjectId = null): bool;

    public function attendanceRoster(int $classId, int $yearId, string $date): array;

    public function classAndYearShareTenant(int $classId, int $yearId): bool;

    public function saveAttendance(int $classId, int $yearId, string $date, array $students, int $userId): void;
}
