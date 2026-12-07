<?php

namespace App\Services\Grade;

use App\Enums\SchoolRole;
use App\Models\School;
use App\Models\User;
use App\Repositories\Grade\GradeRepository;
use App\Services\Tenancy\TenantContext;
use App\Support\SchoolClock;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Itmm\EasyRepository\Service;

class GradeServiceImplement extends Service
{
    public function __construct(protected GradeRepository $mainRepository) {}

    public function gradePage(User $user, array $filters): array
    {
        $years = $this->yearOptions();
        $yearId = (int) ($filters['academic_year_id'] ?? $this->activeYearId($years));
        $classes = $this->mainRepository->availableClasses($user, $yearId ?: null);
        $classId = (int) ($filters['school_class_id'] ?? ($classes[0]['value'] ?? 0));
        if ($classId && ! collect($classes)->contains(fn ($row) => (int) $row['value'] === $classId)) {
            abort(403);
        }
        $subjects = $classId && $yearId ? $this->mainRepository->availableSubjects($user, $classId, $yearId) : [];
        $subjectId = (int) ($filters['subject_id'] ?? ($subjects[0]['value'] ?? 0));
        if ($subjectId && ! collect($subjects)->contains(fn ($row) => (int) $row['value'] === $subjectId)) {
            abort(403);
        }
        $assessment = trim((string) ($filters['assessment_name'] ?? 'Penilaian 1')) ?: 'Penilaian 1';
        $roster = $classId && $yearId && $subjectId ? $this->mainRepository->gradeRoster($classId, $yearId, $subjectId, $assessment) : [];
        $maxScore = $filters['max_score'] ?? ($roster[0]['max_score'] ?? 100);
        $assessmentDate = $filters['assessment_date'] ?? SchoolClock::today();

        return [
            'years' => $years, 'classes' => $classes, 'subjects' => $subjects,
            'selected_year' => $yearId ?: null, 'selected_class' => $classId ?: null, 'selected_subject' => $subjectId ?: null,
            'assessment_name' => $assessment, 'assessment_date' => $assessmentDate,
            'max_score' => $maxScore, 'students' => $roster,
            'grade_lock' => [
                'days' => $this->lockAfterDays(),
                'locked' => $this->isLocked($assessmentDate) && ! $this->canOverrideLock(),
            ],
        ];
    }

    public function saveGrades(User $user, array $data): void
    {
        $classId = (int) $data['school_class_id'];
        $yearId = (int) $data['academic_year_id'];
        $subjectId = (int) $data['subject_id'];
        abort_unless($this->mainRepository->teacherCanAccess($user, $classId, $yearId, $subjectId), 403);

        // Kebijakan kunci nilai sekolah: guru tidak dapat mengoreksi nilai
        // setelah batas hari terlewati. Admin/tata usaha tetap dapat
        // mengoreksi, dan setiap penyimpanan tercatat di audit log.
        if ($this->isLocked($data['assessment_date']) && ! $this->canOverrideLock()) {
            $days = $this->lockAfterDays();
            throw ValidationException::withMessages([
                'students' => "Nilai untuk asesmen ini sudah dikunci ({$days} hari setelah tanggal asesmen). Hubungi administrator sekolah untuk koreksi.",
            ]);
        }

        foreach ($data['students'] as $row) {
            if (isset($row['score']) && $row['score'] !== '' && (float) $row['score'] > (float) $data['max_score']) {
                throw ValidationException::withMessages(['students' => 'Nilai siswa tidak boleh melebihi nilai maksimum.']);
            }
        }
        $expected = collect($this->mainRepository->gradeRoster($classId, $yearId, $subjectId, $data['assessment_name']))->pluck('enrollment_id')->map(fn ($id) => (int) $id)->sort()->values();
        $provided = collect($data['students'])->pluck('enrollment_id')->map(fn ($id) => (int) $id)->sort()->values();
        if ($expected->all() !== $provided->all()) {
            throw ValidationException::withMessages(['students' => 'Daftar siswa berubah. Muat ulang halaman sebelum menyimpan nilai.']);
        }
        if (! $this->mainRepository->classYearSubjectShareTenant($classId, $yearId, $subjectId)) {
            throw ValidationException::withMessages(['subject_id' => 'Kelas, tahun ajaran, dan mata pelajaran bukan milik sekolah yang sama.']);
        }
        $this->mainRepository->saveGrades($data, $user->id);
    }

    private function yearOptions(): array
    {
        return collect($this->mainRepository->catalogRecords('academic-years'))->map(fn ($row) => [
            'value' => $row['id'], 'label' => $row['name'], 'active' => $row['is_active'],
        ])->all();
    }

    /** Batas koreksi nilai (hari) untuk sekolah aktif; null = tanpa kunci. */
    private function lockAfterDays(): ?int
    {
        $schoolId = TenantContext::active()->schoolId();

        return $schoolId === null
            ? null
            : School::query()->whereKey($schoolId)->value('grade_lock_after_days');
    }

    private function isLocked(string $assessmentDate): bool
    {
        $days = $this->lockAfterDays();
        if ($days === null) {
            return false;
        }

        return SchoolClock::today() > Carbon::parse($assessmentDate)->addDays($days)->toDateString();
    }

    private function canOverrideLock(): bool
    {
        return in_array(TenantContext::active()->role(), [SchoolRole::ADMIN, SchoolRole::STAFF], true);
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
