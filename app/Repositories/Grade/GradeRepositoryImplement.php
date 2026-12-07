<?php

namespace App\Repositories\Grade;

use App\Enums\SchoolRole;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Itmm\EasyRepository\Implementations\Eloquent;

class GradeRepositoryImplement extends Eloquent implements GradeRepository
{
    public function __construct(protected Grade $model) {}

    public function catalogRecords(string $section): array
    {
        if ($section !== 'academic-years') {
            return [];
        }

        return AcademicYear::query()->orderByDesc('starts_at')->get()
            ->map(fn (AcademicYear $row) => [
                'id' => $row->id, 'name' => $row->name, 'starts_at' => $row->starts_at->format('Y-m-d'),
                'ends_at' => $row->ends_at->format('Y-m-d'), 'is_active' => $row->is_active,
                'status_label' => $row->is_active ? 'Aktif' : 'Arsip',
            ])->values()->all();
    }

    public function availableClasses(User $user, ?int $yearId = null): array
    {
        $query = SchoolClass::query()->when($yearId, fn ($q) => $q->whereHas('enrollments', fn ($e) => $e
            ->where('academic_year_id', $yearId)->where('status', 'active')))->orderBy('grade_level')->orderBy('section');
        if (TenantContext::active()->role() === SchoolRole::TEACHER) {
            $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');
            if (! $teacherId) {
                return [];
            }
            $query->where(function ($q) use ($teacherId, $yearId) {
                $q->where('homeroom_teacher_id', $teacherId)->orWhereHas('teacherAssignments', fn ($a) => $a
                    ->where('teacher_id', $teacherId)->when($yearId, fn ($inner) => $inner->where('academic_year_id', $yearId)));
            });
        }

        return $query->get()->map(fn (SchoolClass $row) => ['value' => $row->id, 'label' => $row->name])->all();
    }

    public function availableSubjects(User $user, int $classId, int $yearId): array
    {
        $query = Subject::query()->orderBy('name');
        if (TenantContext::active()->role() === SchoolRole::TEACHER) {
            $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');
            if (! $teacherId) {
                return [];
            }
            $query->whereHas('teacherAssignments', fn ($a) => $a->where('teacher_id', $teacherId)
                ->where('school_class_id', $classId)->where('academic_year_id', $yearId));
        }

        return $query->get()->map(fn (Subject $row) => ['value' => $row->id, 'label' => "{$row->code} · {$row->name}"])->all();
    }

    public function teacherCanAccess(User $user, int $classId, int $yearId, ?int $subjectId = null): bool
    {
        if (TenantContext::active()->role() !== SchoolRole::TEACHER) {
            return true;
        }
        $teacherId = Teacher::query()->where('user_id', $user->id)->value('id');
        if (! $teacherId) {
            return false;
        }
        if ($subjectId) {
            return TeacherAssignment::query()->where('teacher_id', $teacherId)->where('school_class_id', $classId)
                ->where('academic_year_id', $yearId)->where('subject_id', $subjectId)->exists();
        }

        return TeacherAssignment::query()->where('teacher_id', $teacherId)->where('school_class_id', $classId)->where('academic_year_id', $yearId)->exists()
            || SchoolClass::query()->whereKey($classId)->where('homeroom_teacher_id', $teacherId)->exists();
    }

    public function gradeRoster(int $classId, int $yearId, int $subjectId, string $assessmentName): array
    {
        return StudentEnrollment::query()->with(['student', 'grades' => fn ($q) => $q->where('subject_id', $subjectId)->where('assessment_name', $assessmentName)])
            ->where('school_class_id', $classId)->where('academic_year_id', $yearId)->where('status', 'active')->orderBy('id')->get()
            ->map(function (StudentEnrollment $row) {
                $grade = $row->grades->first();

                return [
                    'enrollment_id' => $row->id, 'student_number' => $row->student->student_number,
                    'name' => $row->student->name, 'score' => $grade?->score, 'max_score' => $grade?->max_score,
                    'note' => $grade?->note ?? '',
                ];
            })->all();
    }

    public function classYearSubjectShareTenant(int $classId, int $yearId, int $subjectId): bool
    {
        $schoolId = TenantContext::active()->schoolId();

        return $schoolId !== null
            && SchoolClass::query()->whereKey($classId)->where('school_id', $schoolId)->exists()
            && AcademicYear::query()->whereKey($yearId)->where('school_id', $schoolId)->exists()
            && Subject::query()->whereKey($subjectId)->where('school_id', $schoolId)->exists();
    }

    public function saveGrades(array $data, int $userId): void
    {
        DB::transaction(function () use ($data, $userId) {
            // max_score adalah milik ASESMEN (kelas + mapel + nama asesmen),
            // bukan milik baris siswa. Menyimpan ulang daftar nilai dengan
            // nilai maksimum baru harus ikut memperbarui baris yang tidak
            // dikirim dengan skor (mis. siswa yang belum dinilai atau dikosongkan),
            // supaya satu asesmen tidak menyimpan dua skala berbeda.
            $this->syncAssessmentMaxScore($data, $userId);

            foreach ($data['students'] as $row) {
                $score = $row['score'] ?? null;
                if ($score === null || $score === '') {
                    continue;
                }
                $record = Grade::query()->firstOrNew(
                    ['student_enrollment_id' => $row['enrollment_id'], 'subject_id' => $data['subject_id'], 'assessment_name' => $data['assessment_name']],
                );
                $old = $record->exists ? $this->gradeSnapshot($record) : null;
                $record->fill(['assessment_date' => $data['assessment_date'] ?? null, 'score' => $score, 'max_score' => $data['max_score'],
                    'note' => ($row['note'] ?? '') === '' ? null : $row['note'], 'recorded_by' => $userId]);
                $new = $this->gradeSnapshot($record);
                if ($old === $new) {
                    continue;
                }
                $record->save();
                $this->audit($userId, $old === null ? 'created' : 'updated', 'grade', $record->id, $old, $new);
            }
        });
    }

    /** Samakan max_score seluruh baris asesmen yang sama, dengan jejak audit. */
    private function syncAssessmentMaxScore(array $data, int $userId): void
    {
        $maxScore = (float) $data['max_score'];
        $enrollmentIds = collect($data['students'])->pluck('enrollment_id')->map(fn ($id) => (int) $id)->all();

        $existing = Grade::query()
            ->whereIn('student_enrollment_id', $enrollmentIds)
            ->where('subject_id', $data['subject_id'])
            ->where('assessment_name', $data['assessment_name'])
            ->get()
            ->filter(fn (Grade $grade) => $grade->max_score === null || round((float) $grade->max_score, 2) !== round($maxScore, 2));

        foreach ($existing as $grade) {
            $old = $this->gradeSnapshot($grade);
            $grade->max_score = $maxScore;
            if ($grade->score !== null && (float) $grade->score > $maxScore) {
                // Nilai lama di atas skala baru: skala tetap disamakan, nilai
                // dibiarkan dan ditandai lewat catatan agar guru meninjau ulang.
                $grade->note = trim(($grade->note ? $grade->note.' ' : '').'[perlu ditinjau: nilai di atas maksimum baru]');
            }
            $grade->save();
            $this->audit($userId, 'updated', 'grade', $grade->id, $old, $this->gradeSnapshot($grade));
        }
    }

    private function gradeSnapshot(Grade $grade): array
    {
        return [
            'assessment_date' => $grade->assessment_date?->format('Y-m-d'),
            'score' => $grade->score === null ? null : round((float) $grade->score, 2),
            'max_score' => $grade->max_score === null ? null : round((float) $grade->max_score, 2),
            'note' => $grade->note,
        ];
    }

    private function audit(int $userId, string $event, string $type, int $id, ?array $old, array $new): void
    {
        AuditLog::query()->create([
            'user_id' => $userId, 'event' => $event, 'auditable_type' => $type,
            'auditable_id' => $id, 'old_values' => $old, 'new_values' => $new,
        ]);
    }
}
