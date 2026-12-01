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

    public function catalogOptions(): array;

    public function masterDataSummary(): array;

    public function saveCatalog(string $section, ?int $id, array $data): array;

    public function deleteCatalog(string $section, int $id): bool;

    public function dashboardData(?int $yearId = null): array;
}
