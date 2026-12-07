<?php

namespace App\Repositories\ReportCard;

use App\Models\Student;
use App\Models\StudentEnrollment;
use Itmm\EasyRepository\Repository;

interface ReportCardRepository extends Repository
{
    public function student(int $studentId): ?Student;

    /** @return list<array{value: int, label: string}> tahun ajaran yang punya penempatan siswa ini */
    public function yearsForStudent(int $studentId): array;

    public function enrollment(int $studentId, int $yearId): ?StudentEnrollment;

    /** @return list<array<string, mixed>> nilai per asesmen */
    public function assessments(int $enrollmentId): array;

    /** @return array{present: int, sick: int, excused: int, absent: int, total: int} */
    public function attendance(int $enrollmentId): array;

    /** @return array{name: string, average: float|null, rank: int|null, class_size: int|null} ringkasan kelas siswa */
    public function classStanding(StudentEnrollment $enrollment): array;

    public function schoolProfile(): array;
}
