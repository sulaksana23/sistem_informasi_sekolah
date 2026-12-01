<?php

namespace App\Repositories\Enrollment;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\Tenancy\TenantContext;
use Itmm\EasyRepository\Implementations\Eloquent;

class EnrollmentRepositoryImplement extends Eloquent implements EnrollmentRepository
{
    public function __construct(protected StudentEnrollment $model) {}

    public function relationData(?int $yearId = null): array
    {
        $years = AcademicYear::query()->orderByDesc('starts_at')->get(['id', 'name'])
            ->map(fn ($row) => ['value' => $row->id, 'label' => $row->name])->all();
        $classes = SchoolClass::query()->orderBy('grade_level')->orderBy('section')->get(['id', 'name'])
            ->map(fn ($row) => ['value' => $row->id, 'label' => $row->name])->all();

        return [
            'students' => Student::query()->where('status', 'active')->orderBy('name')->get(['id', 'student_number', 'name'])
                ->map(fn ($row) => ['value' => $row->id, 'label' => "{$row->student_number} · {$row->name}"])->all(),
            'classes' => $classes, 'years' => $years,
            'records' => StudentEnrollment::query()->with(['student', 'schoolClass', 'academicYear'])
                ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))->latest('enrolled_at')->get()
                ->map(fn (StudentEnrollment $row) => [
                    'id' => $row->id, 'student' => "{$row->student->student_number} · {$row->student->name}",
                    'class' => $row->schoolClass->name, 'year' => $row->academicYear->name,
                    'enrolled_at' => $row->enrolled_at->format('Y-m-d'), 'status' => $row->status->label(),
                ])->all(),
        ];
    }

    public function storeEnrollment(array $data): void
    {
        StudentEnrollment::query()->create($data);
    }

    public function deleteEnrollment(int $id): bool
    {
        $row = StudentEnrollment::query()->findOrFail($id);
        if ($row->attendances()->exists() || $row->grades()->exists()) {
            return false;
        }
        $row->delete();

        return true;
    }

    public function classAndYearShareTenant(int $classId, int $yearId): bool
    {
        $schoolId = TenantContext::active()->schoolId();

        return $schoolId !== null
            && SchoolClass::query()->whereKey($classId)->where('school_id', $schoolId)->exists()
            && AcademicYear::query()->whereKey($yearId)->where('school_id', $schoolId)->exists();
    }

    public function enrollmentInputsShareTenant(int $studentId, int $classId, int $yearId): bool
    {
        $schoolId = TenantContext::active()->schoolId();

        return $this->classAndYearShareTenant($classId, $yearId)
            && $schoolId !== null
            && Student::query()->whereKey($studentId)->where('school_id', $schoolId)->exists();
    }
}
