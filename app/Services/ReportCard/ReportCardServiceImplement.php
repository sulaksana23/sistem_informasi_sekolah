<?php

namespace App\Services\ReportCard;

use App\Repositories\ReportCard\ReportCardRepository;
use Itmm\EasyRepository\Service;

/**
 * Rapor siswa: identitas, kehadiran, nilai per mata pelajaran, dan peringkat
 * kelas pada satu tahun ajaran. Hanya baca.
 */
class ReportCardServiceImplement extends Service
{
    public function __construct(protected ReportCardRepository $mainRepository) {}

    public function page(int $studentId, ?int $yearId): array
    {
        $student = $this->mainRepository->student($studentId);
        abort_if($student === null, 404);

        $years = $this->mainRepository->yearsForStudent($studentId);
        $yearId ??= isset($years[0]) ? (int) $years[0]['value'] : null;
        if ($yearId !== null && ! collect($years)->contains(fn ($row) => (int) $row['value'] === $yearId)) {
            abort(404);
        }

        $enrollment = $yearId === null ? null : $this->mainRepository->enrollment($studentId, $yearId);
        $assessments = $enrollment === null ? [] : $this->mainRepository->assessments($enrollment->id);

        return [
            'school' => $this->mainRepository->schoolProfile(),
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'student_number' => $student->student_number,
                'nisn' => $student->nisn,
                'gender_label' => $student->gender->label(),
                'birth_date' => $student->birth_date?->format('Y-m-d'),
                'status_label' => $student->status->label(),
                'address' => $student->address,
            ],
            'years' => $years,
            'selected_year' => $yearId,
            'year_name' => $enrollment?->academicYear?->name,
            'class_name' => $enrollment?->schoolClass?->name,
            'homeroom_teacher' => $enrollment?->schoolClass?->homeroomTeacher?->name,
            'enrolled' => $enrollment !== null,
            'attendance' => $enrollment === null ? null : $this->mainRepository->attendance($enrollment->id),
            'subjects' => $this->groupBySubject($assessments),
            'summary' => $enrollment === null ? null : $this->mainRepository->classStanding($enrollment),
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * Kelompokkan nilai per mata pelajaran + hitung rata-rata mapel
     * (dinormalisasi terhadap nilai maksimum tiap asesmen).
     *
     * @param  list<array<string, mixed>>  $assessments
     * @return list<array<string, mixed>>
     */
    private function groupBySubject(array $assessments): array
    {
        $grouped = [];
        foreach ($assessments as $row) {
            $key = (string) $row['subject_id'];
            $grouped[$key] ??= [
                'subject' => $row['subject'], 'subject_code' => $row['subject_code'], 'assessments' => [],
            ];
            $grouped[$key]['assessments'][] = [
                'name' => $row['assessment_name'],
                'date' => $row['assessment_date'],
                'score' => $row['score'],
                'max_score' => $row['max_score'],
                'percentage' => $row['percentage'],
                'note' => $row['note'],
            ];
        }

        foreach ($grouped as $key => $subject) {
            $percentages = array_values(array_filter(array_column($subject['assessments'], 'percentage'), fn ($value) => $value !== null));
            $grouped[$key]['average'] = $percentages === [] ? null : round(array_sum($percentages) / count($percentages), 2);
        }

        usort($grouped, fn (array $a, array $b) => strcmp((string) $a['subject'], (string) $b['subject']));

        return array_values($grouped);
    }
}
