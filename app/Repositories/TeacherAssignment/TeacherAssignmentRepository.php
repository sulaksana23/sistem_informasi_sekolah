<?php

namespace App\Repositories\TeacherAssignment;

use Itmm\EasyRepository\Repository;

interface TeacherAssignmentRepository extends Repository
{
    public function relationData(?int $yearId = null): array;

    public function storeTeacherAssignment(array $data): void;

    public function deleteTeacherAssignment(int $id): bool;

    public function classYearSubjectShareTenant(int $classId, int $yearId, int $subjectId): bool;

    public function assignmentInputsShareTenant(int $teacherId, int $classId, int $subjectId, int $yearId): bool;
}
