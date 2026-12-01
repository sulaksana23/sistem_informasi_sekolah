<?php

namespace App\Repositories\Report;

use Itmm\EasyRepository\Repository;

interface ReportRepository extends Repository
{
    public function catalogRecords(string $section): array;

    public function reportData(int $yearId, ?int $classId = null): array;
}
