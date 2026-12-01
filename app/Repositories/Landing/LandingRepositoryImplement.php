<?php

namespace App\Repositories\Landing;

use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Model;
use Itmm\EasyRepository\Implementations\Eloquent;

/**
 * Data halaman depan publik. Request tamu tidak punya TenantContext, jadi
 * scope `tenant` dilepas secara eksplisit dan diganti filter school_id yang
 * pasti; hanya angka agregat yang keluar dari sini, bukan baris data.
 */
class LandingRepositoryImplement extends Eloquent implements LandingRepository
{
    public function __construct(protected School $model) {}

    public function publicSchool(?int $schoolId): ?School
    {
        $query = $this->model->newQuery();

        return $schoolId !== null ? $query->find($schoolId) : $query->orderBy('id')->first();
    }

    public function publicCounts(int $schoolId): array
    {
        return [
            'students' => $this->countFor(Student::class, $schoolId),
            'teachers' => $this->countFor(Teacher::class, $schoolId),
            'classes' => $this->countFor(SchoolClass::class, $schoolId),
            'subjects' => $this->countFor(Subject::class, $schoolId),
        ];
    }

    /** @param class-string<Model> $model */
    private function countFor(string $model, int $schoolId): int
    {
        return $model::query()->withoutGlobalScope('tenant')->where('school_id', $schoolId)->count();
    }
}
