<?php

namespace App\Repositories\TeacherAssignment;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Services\Tenancy\TenantContext;
use Itmm\EasyRepository\Implementations\Eloquent;

class TeacherAssignmentRepositoryImplement extends Eloquent implements TeacherAssignmentRepository
{
    public function __construct(protected TeacherAssignment $model) {}

    public function relationData(?int $yearId = null): array
    {
        $years = AcademicYear::query()->orderByDesc('starts_at')->get(['id', 'name'])
            ->map(fn ($row) => ['value' => $row->id, 'label' => $row->name])->all();
        $classes = SchoolClass::query()->orderBy('grade_level')->orderBy('section')->get(['id', 'name'])
            ->map(fn ($row) => ['value' => $row->id, 'label' => $row->name])->all();

        return [
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('name')->get(['id', 'employee_number', 'name'])
                ->map(fn ($row) => ['value' => $row->id, 'label' => "{$row->employee_number} · {$row->name}"])->all(),
            'classes' => $classes,
            'subjects' => Subject::query()->orderBy('name')->get(['id', 'code', 'name'])
                ->map(fn ($row) => ['value' => $row->id, 'label' => "{$row->code} · {$row->name}"])->all(),
            'years' => $years,
            'records' => TeacherAssignment::query()->with(['teacher', 'schoolClass', 'subject', 'academicYear'])
                ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))->latest()->get()
                ->map(fn (TeacherAssignment $row) => [
                    'id' => $row->id, 'teacher' => "{$row->teacher->employee_number} · {$row->teacher->name}",
                    'class' => $row->schoolClass->name, 'subject' => "{$row->subject->code} · {$row->subject->name}",
                    'year' => $row->academicYear->name,
                ])->all(),
        ];
    }

    public function storeTeacherAssignment(array $data): void
    {
        TeacherAssignment::query()->create($data);
    }

    public function deleteTeacherAssignment(int $id): bool
    {
        $row = TeacherAssignment::query()->findOrFail($id);
        $hasGrades = Grade::query()->where('subject_id', $row->subject_id)->whereHas('enrollment', fn ($q) => $q
            ->where('school_class_id', $row->school_class_id)->where('academic_year_id', $row->academic_year_id))->exists();
        if ($hasGrades) {
            return false;
        }
        $row->delete();

        return true;
    }

    public function classYearSubjectShareTenant(int $classId, int $yearId, int $subjectId): bool
    {
        $schoolId = TenantContext::active()->schoolId();

        return $schoolId !== null
            && SchoolClass::query()->whereKey($classId)->where('school_id', $schoolId)->exists()
            && AcademicYear::query()->whereKey($yearId)->where('school_id', $schoolId)->exists()
            && Subject::query()->whereKey($subjectId)->where('school_id', $schoolId)->exists();
    }

    public function assignmentInputsShareTenant(int $teacherId, int $classId, int $subjectId, int $yearId): bool
    {
        $schoolId = TenantContext::active()->schoolId();

        return $this->classYearSubjectShareTenant($classId, $yearId, $subjectId)
            && $schoolId !== null
            && Teacher::query()->whereKey($teacherId)->where('school_id', $schoolId)->exists();
    }
}
