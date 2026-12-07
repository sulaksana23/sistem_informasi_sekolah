<?php

namespace App\Repositories\Portal;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\LessonSchedule;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Itmm\EasyRepository\Implementations\Eloquent;

class PortalRepositoryImplement extends Eloquent implements PortalRepository
{
    public function __construct(protected Student $model) {}

    public function studentForUser(int $userId): ?Student
    {
        return Student::query()->where('user_id', $userId)->first();
    }

    public function currentEnrollment(Student $student): ?array
    {
        $enrollment = StudentEnrollment::query()
            ->with(['schoolClass:id,name', 'academicYear:id,name'])
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->orderByDesc('academic_year_id')
            ->first();

        if ($enrollment === null) {
            return null;
        }

        return [
            'id' => $enrollment->id,
            'academic_year_id' => $enrollment->academic_year_id,
            'year_name' => $enrollment->academicYear?->name,
            'school_class_id' => $enrollment->school_class_id,
            'class_name' => $enrollment->schoolClass?->name,
        ];
    }

    public function attendanceSummary(int $studentId, ?int $yearId): array
    {
        $rows = Attendance::query()
            ->whereHas('enrollment', fn ($query) => $query
                ->where('student_id', $studentId)
                ->when($yearId, fn ($inner) => $inner->where('academic_year_id', $yearId)))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summary = ['total' => 0];
        foreach (AttendanceStatus::cases() as $status) {
            $summary[$status->value] = (int) ($rows[$status->value] ?? 0);
            $summary['total'] += $summary[$status->value];
        }

        return $summary;
    }

    public function grades(int $studentId, ?int $yearId): array
    {
        return Grade::query()
            ->with('subject:id,name')
            ->whereHas('enrollment', fn ($query) => $query
                ->where('student_id', $studentId)
                ->when($yearId, fn ($inner) => $inner->where('academic_year_id', $yearId)))
            ->orderBy('assessment_date')
            ->get()
            ->groupBy(fn (Grade $grade) => $grade->subject_id)
            ->map(function ($rows) {
                $first = $rows->first();
                $percentages = $rows->filter(fn (Grade $grade) => (float) $grade->max_score > 0)
                    ->map(fn (Grade $grade) => (float) $grade->score * 100 / (float) $grade->max_score);

                return [
                    'subject' => $first->subject?->name,
                    'assessments' => $rows->count(),
                    'average' => $percentages->isEmpty() ? null : round($percentages->avg(), 2),
                    'latest' => $rows->sortByDesc('assessment_date')->first()?->assessment_name,
                ];
            })
            ->sortBy('subject')
            ->values()
            ->all();
    }

    public function schedule(?int $classId, ?int $yearId): array
    {
        if ($classId === null || $yearId === null) {
            return [];
        }

        return LessonSchedule::query()
            ->with(['subject:id,name', 'teacher:id,name'])
            ->where('school_class_id', $classId)
            ->where('academic_year_id', $yearId)
            ->orderBy('day_of_week')->orderBy('starts_at')
            ->get()
            ->map(fn (LessonSchedule $row) => [
                'id' => $row->id,
                'day_of_week' => $row->day_of_week,
                'day_label' => LessonSchedule::dayLabel($row->day_of_week),
                'starts_at' => substr((string) $row->starts_at, 0, 5),
                'ends_at' => substr((string) $row->ends_at, 0, 5),
                'subject' => $row->subject?->name,
                'teacher' => $row->teacher?->name,
                'room' => $row->room,
            ])->all();
    }
}
