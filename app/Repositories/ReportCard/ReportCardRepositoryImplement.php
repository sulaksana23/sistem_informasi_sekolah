<?php

namespace App\Repositories\ReportCard;

use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Itmm\EasyRepository\Implementations\Eloquent;

class ReportCardRepositoryImplement extends Eloquent implements ReportCardRepository
{
    public function __construct(protected Student $model) {}

    public function student(int $studentId): ?Student
    {
        return Student::query()->find($studentId);
    }

    public function yearsForStudent(int $studentId): array
    {
        return AcademicYear::query()
            ->whereHas('enrollments', fn ($query) => $query->where('student_id', $studentId))
            ->orderByDesc('starts_at')
            ->get()
            ->map(fn (AcademicYear $row) => ['value' => $row->id, 'label' => $row->name])
            ->all();
    }

    public function enrollment(int $studentId, int $yearId): ?StudentEnrollment
    {
        return StudentEnrollment::query()
            ->with(['schoolClass:id,name,homeroom_teacher_id', 'schoolClass.homeroomTeacher:id,name', 'academicYear:id,name'])
            ->where('student_id', $studentId)
            ->where('academic_year_id', $yearId)
            ->first();
    }

    public function assessments(int $enrollmentId): array
    {
        return Grade::query()
            ->with('subject:id,name,code')
            ->where('student_enrollment_id', $enrollmentId)
            ->orderBy('subject_id')->orderBy('assessment_date')->orderBy('id')
            ->get()
            ->map(fn (Grade $row) => [
                'id' => $row->id,
                'subject_id' => $row->subject_id,
                'subject' => $row->subject?->name,
                'subject_code' => $row->subject?->code,
                'assessment_name' => $row->assessment_name,
                'assessment_date' => $row->assessment_date?->format('Y-m-d'),
                'score' => $row->score === null ? null : (float) $row->score,
                'max_score' => $row->max_score === null ? null : (float) $row->max_score,
                'percentage' => $row->score === null || (float) $row->max_score <= 0
                    ? null
                    : round((float) $row->score * 100 / (float) $row->max_score, 2),
                'note' => $row->note,
            ])->all();
    }

    public function attendance(int $enrollmentId): array
    {
        $rows = Attendance::query()
            ->where('student_enrollment_id', $enrollmentId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summary = ['present' => 0, 'sick' => 0, 'excused' => 0, 'absent' => 0, 'total' => 0];
        foreach (AttendanceStatus::cases() as $status) {
            $summary[$status->value] = (int) ($rows[$status->value] ?? 0);
            $summary['total'] += $summary[$status->value];
        }

        return $summary;
    }

    public function classStanding(StudentEnrollment $enrollment): array
    {
        // Rata-rata seluruh siswa di kelas/tahun yang sama, dihitung satu kueri
        // agregat supaya peringkat tidak memicu kueri per siswa.
        $averages = StudentEnrollment::query()
            ->where('school_class_id', $enrollment->school_class_id)
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->where('status', 'active')
            ->withAvg('grades as average_score', DB::raw('(score * 100.0) / max_score'))
            ->get()
            ->map(fn (StudentEnrollment $row) => [
                'id' => $row->id,
                'average' => $row->average_score === null ? null : round((float) $row->average_score, 2),
            ]);

        $mine = $averages->firstWhere('id', $enrollment->id);
        $scored = $averages->filter(fn (array $row) => $row['average'] !== null)
            ->sortByDesc('average')->values();

        $rank = $mine === null || $mine['average'] === null
            ? null
            : $scored->search(fn (array $row) => $row['id'] === $enrollment->id) + 1;

        return [
            'name' => $enrollment->schoolClass?->name,
            'average' => $mine['average'] ?? null,
            'rank' => $rank === false ? null : $rank,
            'class_size' => $scored->count(),
        ];
    }

    public function schoolProfile(): array
    {
        $schoolId = TenantContext::active()->schoolId();
        $school = $schoolId === null ? null : School::query()->find($schoolId);

        return [
            'name' => $school?->name,
            'npsn' => $school?->npsn,
            'address' => $school?->address,
            'phone' => $school?->phone,
            'email' => $school?->email,
            'website' => $school?->website,
            'headmaster_name' => $school?->headmaster_name,
        ];
    }
}
