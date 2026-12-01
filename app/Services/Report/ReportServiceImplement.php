<?php

namespace App\Services\Report;

use App\Repositories\Report\ReportRepository;
use Itmm\EasyRepository\Service;

class ReportServiceImplement extends Service
{
    public function __construct(protected ReportRepository $mainRepository) {}

    public function reportPage(array $filters): array
    {
        $years = $this->yearOptions();
        $yearId = (int) ($filters['academic_year_id'] ?? $this->activeYearId($years));
        $classId = isset($filters['school_class_id']) && $filters['school_class_id'] !== '' ? (int) $filters['school_class_id'] : null;
        $classes = collect($this->mainRepository->catalogRecords('classes'))->map(fn ($row) => [
            'value' => $row['id'], 'label' => $row['name'],
        ])->all();
        $selectedClassExists = ! $classId || collect($classes)->contains(fn ($row) => (int) $row['value'] === $classId);
        abort_unless($selectedClassExists, 404);

        return [
            'years' => $years, 'classes' => $classes, 'selected_year' => $yearId ?: null, 'selected_class' => $classId,
            'summary' => $yearId ? $this->mainRepository->reportData($yearId, $classId) : [
                'students' => 0, 'attendance_records' => 0, 'present_records' => 0, 'absent_records' => 0, 'average_score' => null, 'rows' => [],
            ],
        ];
    }

    private function yearOptions(): array
    {
        return collect($this->mainRepository->catalogRecords('academic-years'))->map(fn ($row) => [
            'value' => $row['id'], 'label' => $row['name'], 'active' => $row['is_active'],
        ])->all();
    }

    private function activeYearId(array $years): ?int
    {
        foreach ($years as $year) {
            if ($year['active']) {
                return (int) $year['value'];
            }
        }

        return isset($years[0]) ? (int) $years[0]['value'] : null;
    }
}
