<?php

namespace App\Repositories\Calendar;

use App\Models\AcademicEvent;
use Itmm\EasyRepository\Repository;

interface CalendarRepository extends Repository
{
    /** @return list<array{value: int, label: string}> */
    public function yearOptions(): array;

    /** @return list<array<string, mixed>> */
    public function events(?int $yearId): array;

    public function findEvent(int $id): ?AcademicEvent;

    public function academicYearExists(int $yearId): bool;

    /** @param array<string, mixed> $data */
    public function saveEvent(?int $id, array $data): AcademicEvent;

    public function deleteEvent(AcademicEvent $event): void;
}
