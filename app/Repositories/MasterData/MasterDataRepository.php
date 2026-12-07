<?php

namespace App\Repositories\MasterData;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Itmm\EasyRepository\Repository;

interface MasterDataRepository extends Repository
{
    public function classSectionExists(int $gradeLevel, string $section, ?int $exceptId = null): bool;

    public function schoolProfile(): array;

    public function updateSchoolProfile(array $data): void;

    public function catalogRecords(string $section): array;

    public function catalogPage(string $section, ?string $search, int $perPage): LengthAwarePaginator;

    public function catalogArchivePage(string $section, ?string $search, int $perPage): LengthAwarePaginator;

    public function restoreCatalog(string $section, int $id): void;

    public function studentsForExport(): iterable;

    /** @param list<string> $numbers */
    public function existingStudentNumbers(array $numbers): array;

    /** @param list<string> $numbers */
    public function existingStudentNisn(array $numbers): array;

    /** @param list<array<string, mixed>> $rows */
    public function insertStudents(array $rows): int;

    public function catalogOptions(): array;

    public function masterDataSummary(): array;

    public function saveCatalog(string $section, ?int $id, array $data): array;

    public function deleteCatalog(string $section, int $id): bool;

    public function dashboardData(?int $yearId = null): array;
}
