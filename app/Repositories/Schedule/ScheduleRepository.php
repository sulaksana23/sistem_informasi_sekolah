<?php

namespace App\Repositories\Schedule;

use App\Models\LessonSchedule;
use Itmm\EasyRepository\Repository;

interface ScheduleRepository extends Repository
{
    /** @return list<array{value: int, label: string}> */
    public function yearOptions(): array;

    /** @return list<array{value: int, label: string}> */
    public function classOptions(): array;

    /** @return list<array{value: int, label: string}> */
    public function subjectOptions(): array;

    /** @return list<array{value: int, label: string}> */
    public function teacherOptions(): array;

    /** @return list<array<string, mixed>> */
    public function schedules(?int $yearId, ?int $classId): array;

    public function findSchedule(int $id): ?LessonSchedule;

    public function referencesBelongToSchool(int $yearId, int $classId, int $subjectId, ?int $teacherId): bool;

    /**
     * Jadwal lain yang bentrok: kelas yang sama pada hari yang sama dengan jam
     * beririsan, atau guru yang sama pada hari yang sama dengan jam beririsan.
     *
     * @return list<string> pesan bentrokan
     */
    public function conflicts(int $yearId, int $classId, ?int $teacherId, int $day, string $startsAt, string $endsAt, ?int $exceptId): array;

    /** @param array<string, mixed> $data */
    public function saveSchedule(?int $id, array $data): LessonSchedule;

    public function deleteSchedule(LessonSchedule $schedule): void;
}
