<?php

namespace App\Repositories\MasterData;

use App\Enums\AttendanceStatus;
use App\Enums\SchoolRole;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Grade;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolMembership;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use App\Support\SchoolClock;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Itmm\EasyRepository\Implementations\Eloquent;

class MasterDataRepositoryImplement extends Eloquent implements MasterDataRepository
{
    private const CATALOGS = [
        'students' => Student::class,
        'teachers' => Teacher::class,
        'classes' => SchoolClass::class,
        'subjects' => Subject::class,
        'academic-years' => AcademicYear::class,
    ];

    public function __construct(protected Student $model) {}

    public function classSectionExists(int $gradeLevel, string $section, ?int $exceptId = null): bool
    {
        return SchoolClass::query()->where('grade_level', $gradeLevel)->where('section', $section)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))->exists();
    }

    public function catalogRecords(string $section): array
    {
        if (! isset(self::CATALOGS[$section])) {
            return [];
        }

        return $this->catalogQuery($section, null)->get()->map($this->catalogMapper($section))->values()->all();
    }

    public function catalogPage(string $section, ?string $search, int $perPage): LengthAwarePaginator
    {
        abort_unless(isset(self::CATALOGS[$section]), 404);
        $page = $this->catalogQuery($section, $search)->paginate($perPage)->withQueryString();
        $page->setCollection($page->getCollection()->map($this->catalogMapper($section)));

        return $page;
    }

    public function catalogArchivePage(string $section, ?string $search, int $perPage): LengthAwarePaginator
    {
        abort_unless(in_array($section, ['students', 'teachers'], true), 404);
        $page = $this->catalogQuery($section, $search)->onlyTrashed()->paginate($perPage)->withQueryString();
        $mapper = $this->catalogMapper($section);
        $page->setCollection($page->getCollection()->map(fn ($row) => [
            ...$mapper($row),
            'deleted_at' => $row->deleted_at?->format('Y-m-d H:i'),
        ]));

        return $page;
    }

    public function restoreCatalog(string $section, int $id): void
    {
        abort_unless(in_array($section, ['students', 'teachers'], true), 404);
        $model = self::CATALOGS[$section];
        $record = $model::onlyTrashed()->findOrFail($id);

        // Akun guru yang keanggotaannya sudah dicabut tidak lagi sah untuk
        // ditautkan; pulihkan profilnya tanpa akun alih-alih menolak restore.
        if ($section === 'teachers' && $record->user_id !== null) {
            $stillMember = SchoolMembership::query()
                ->where('school_id', $record->school_id)
                ->where('user_id', $record->user_id)
                ->where('role', SchoolRole::TEACHER->value)
                ->exists();
            if (! $stillMember) {
                $record->user_id = null;
            }
        }

        try {
            DB::transaction(fn () => $record->restore());
        } catch (QueryException) {
            throw ValidationException::withMessages(['record' => $section === 'students'
                ? 'Siswa tidak dapat dipulihkan karena NIS atau NISN-nya sudah dipakai data lain. Ubah nomor data yang aktif terlebih dahulu.'
                : 'Guru tidak dapat dipulihkan karena NIP atau akun login-nya sudah dipakai data lain. Ubah data yang aktif terlebih dahulu.']);
        }
    }

    public function studentsForExport(): iterable
    {
        foreach (Student::query()->orderBy('student_number')->cursor() as $student) {
            yield [
                $student->student_number,
                $student->nisn,
                $student->name,
                $student->gender->value,
                $student->birth_date?->format('Y-m-d'),
                $student->phone,
                $student->address,
                $student->status->value,
            ];
        }
    }

    public function existingStudentNumbers(array $numbers): array
    {
        return Student::query()->whereIn('student_number', $numbers)->pluck('student_number')->all();
    }

    public function existingStudentNisn(array $numbers): array
    {
        return Student::query()->whereIn('nisn', $numbers)->whereNotNull('nisn')->pluck('nisn')->all();
    }

    public function insertStudents(array $rows): int
    {
        return DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                Student::query()->create($row);
            }

            return count($rows);
        });
    }

    private function catalogQuery(string $section, ?string $search): Builder
    {
        $term = $search === null || trim($search) === '' ? null : '%'.addcslashes(trim($search), '%_\\').'%';
        $like = fn (array $columns) => fn (Builder $query) => $query->where(function (Builder $inner) use ($columns, $term) {
            foreach ($columns as $column) {
                $inner->orWhere($column, 'like', $term);
            }
        });

        return match ($section) {
            'students' => Student::query()->with('user:id,name')->when($term, $like(['student_number', 'nisn', 'name']))->orderBy('student_number'),
            'teachers' => Teacher::query()->with('user')->when($term, $like(['employee_number', 'name', 'email']))->orderBy('employee_number'),
            'classes' => SchoolClass::query()->with('homeroomTeacher')->when($term, $like(['name', 'section']))->orderBy('grade_level')->orderBy('section'),
            'subjects' => Subject::query()->when($term, $like(['code', 'name']))->orderBy('name'),
            'academic-years' => AcademicYear::query()->when($term, $like(['name']))->orderByDesc('starts_at'),
        };
    }

    private function catalogMapper(string $section): Closure
    {
        return match ($section) {
            'students' => fn (Student $row) => [
                'id' => $row->id, 'user_id' => $row->user_id, 'user_name' => $row->user?->name,
                'student_number' => $row->student_number, 'nisn' => $row->nisn,
                'name' => $row->name, 'gender' => $row->gender->value, 'gender_label' => $row->gender->label(),
                'birth_date' => $row->birth_date?->format('Y-m-d'), 'phone' => $row->phone, 'address' => $row->address,
                'status' => $row->status->value, 'status_label' => $row->status->label(),
            ],
            'teachers' => fn (Teacher $row) => [
                'id' => $row->id, 'user_id' => $row->user_id, 'user_name' => $row->user?->name,
                'employee_number' => $row->employee_number, 'name' => $row->name, 'email' => $row->email,
                'phone' => $row->phone, 'address' => $row->address, 'status' => $row->status->value,
                'status_label' => $row->status->label(),
            ],
            'classes' => fn (SchoolClass $row) => [
                'id' => $row->id, 'name' => $row->name, 'grade_level' => $row->grade_level, 'section' => $row->section,
                'homeroom_teacher_id' => $row->homeroom_teacher_id, 'homeroom_teacher_name' => $row->homeroomTeacher?->name,
            ],
            'subjects' => fn (Subject $row) => [
                'id' => $row->id, 'code' => $row->code, 'name' => $row->name, 'description' => $row->description,
            ],
            'academic-years' => fn (AcademicYear $row) => [
                'id' => $row->id, 'name' => $row->name, 'starts_at' => $row->starts_at->format('Y-m-d'),
                'ends_at' => $row->ends_at->format('Y-m-d'), 'is_active' => $row->is_active,
                'status_label' => $row->is_active ? 'Aktif' : 'Arsip',
            ],
        };
    }

    public function catalogOptions(): array
    {
        $schoolId = TenantContext::active()->schoolId();

        return [
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('name')->get()
                ->map(fn (Teacher $row) => ['value' => $row->id, 'label' => "{$row->employee_number} · {$row->name}"])->all(),
            // Daftar akun yang menjadi anggota peran teacher pada sekolah aktif.
            'teacher_users' => User::query()->whereHas('memberships', fn ($q) => $q
                ->where('school_id', $schoolId)->where('role', SchoolRole::TEACHER->value))
                ->orderBy('name')->get()
                ->map(fn (User $row) => ['value' => $row->id, 'label' => "{$row->name} · {$row->email}"])->all(),
            // Semua anggota sekolah, dipakai untuk menautkan akun portal siswa/wali.
            'members' => User::query()->whereHas('memberships', fn ($q) => $q->where('school_id', $schoolId))
                ->orderBy('name')->get()
                ->map(fn (User $row) => ['value' => $row->id, 'label' => "{$row->name} · {$row->email}"])->all(),
        ];
    }

    public function schoolProfile(): array
    {
        $school = School::query()->findOrFail(TenantContext::active()->requireSchoolId());

        return [
            'id' => $school->id,
            'name' => $school->name,
            'npsn' => $school->npsn,
            'level' => $school->level?->value,
            'level_label' => $school->level?->label(),
            'status' => $school->status?->value,
            'status_label' => $school->status?->label(),
            'address' => $school->address,
            'phone' => $school->phone,
            'email' => $school->email,
            'website' => $school->website,
            'headmaster_name' => $school->headmaster_name,
            'accreditation' => $school->accreditation,
            'founded_year' => $school->founded_year === null ? null : (int) $school->founded_year,
            'description' => $school->description,
            'grade_lock_after_days' => $school->grade_lock_after_days,
            'created_at' => $school->created_at?->format('Y-m-d'),
            'member_count' => $school->memberships()->count(),
            'student_count' => Student::query()->count(),
            'teacher_count' => Teacher::query()->count(),
        ];
    }

    public function updateSchoolProfile(array $data): void
    {
        $school = School::query()->findOrFail(TenantContext::active()->requireSchoolId());
        $school->fill($data)->save();
    }

    public function masterDataSummary(): array
    {
        return [
            ['key' => 'students', 'title' => 'Siswa', 'count' => Student::query()->count(), 'description' => 'Identitas dan status siswa'],
            ['key' => 'teachers', 'title' => 'Guru', 'count' => Teacher::query()->count(), 'description' => 'Profil guru dan akun login'],
            ['key' => 'classes', 'title' => 'Kelas', 'count' => SchoolClass::query()->count(), 'description' => 'Rombongan belajar dan wali kelas'],
            ['key' => 'subjects', 'title' => 'Mata Pelajaran', 'count' => Subject::query()->count(), 'description' => 'Kode dan nama mata pelajaran'],
            ['key' => 'academic-years', 'title' => 'Tahun Ajaran', 'count' => AcademicYear::query()->count(), 'description' => AcademicYear::query()->where('is_active', true)->value('name') ?? 'Belum ada tahun ajaran aktif'],
            ['key' => 'enrollments', 'title' => 'Penempatan Siswa', 'count' => StudentEnrollment::query()->count(), 'description' => 'Penempatan siswa per tahun ajaran'],
            ['key' => 'teacher-assignments', 'title' => 'Penugasan Guru', 'count' => TeacherAssignment::query()->count(), 'description' => 'Penugasan kelas dan mata pelajaran'],
        ];
    }

    public function saveCatalog(string $section, ?int $id, array $data): array
    {
        $model = self::CATALOGS[$section] ?? abort(404);

        return DB::transaction(function () use ($section, $model, $id, $data) {
            if ($section === 'academic-years' && ($data['is_active'] ?? false)) {
                AcademicYear::query()->where('is_active', true)->update(['is_active' => false]);
            }
            $record = $id ? $model::query()->findOrFail($id) : new $model;
            $old = $record->exists ? $this->auditableSnapshot($record) : null;
            $record->fill($data);
            $record->save();
            $this->auditCatalog($section, $record, $old === null ? 'created' : 'updated', $old);

            return ['id' => $record->id];
        });
    }

    public function deleteCatalog(string $section, int $id): bool
    {
        $model = self::CATALOGS[$section] ?? abort(404);
        $record = $model::query()->findOrFail($id);
        $hasDependencies = match ($section) {
            'students' => $record->enrollments()->exists(),
            'teachers' => $record->assignments()->exists() || $record->homeroomClasses()->exists(),
            'classes' => $record->enrollments()->exists() || $record->teacherAssignments()->exists(),
            'subjects' => $record->teacherAssignments()->exists() || Grade::query()->where('subject_id', $id)->exists(),
            'academic-years' => $record->enrollments()->exists() || $record->teacherAssignments()->exists(),
            default => false,
        };
        if ($hasDependencies) {
            return false;
        }
        $snapshot = $this->auditableSnapshot($record);
        $record->delete();
        $this->auditCatalog($section, $record, 'deleted', $snapshot, ['deleted' => true]);

        return true;
    }

    /** Kolom yang dicatat di audit log untuk master data (tanpa data pribadi berlebih). */
    private function auditableSnapshot(Model $record): array
    {
        $keys = match (true) {
            $record instanceof Student => ['student_number', 'nisn', 'name', 'gender', 'status', 'user_id'],
            $record instanceof Teacher => ['employee_number', 'name', 'email', 'status', 'user_id'],
            $record instanceof SchoolClass => ['name', 'grade_level', 'section', 'homeroom_teacher_id'],
            $record instanceof Subject => ['code', 'name'],
            $record instanceof AcademicYear => ['name', 'starts_at', 'ends_at', 'is_active'],
            default => [],
        };

        $snapshot = [];
        foreach ($keys as $key) {
            $value = $record->getAttribute($key);
            $snapshot[$key] = $value instanceof \BackedEnum ? $value->value : $value;
        }

        return $snapshot;
    }

    private function auditCatalog(string $section, Model $record, string $event, ?array $old, array $new = []): void
    {
        $userId = Auth::id();
        if ($userId === null) {
            return;
        }

        $new = $new === [] ? $this->auditableSnapshot($record) : $new;
        if ($event === 'updated' && $old === $new) {
            return;
        }

        AuditLog::query()->create([
            'user_id' => $userId, 'event' => $event, 'auditable_type' => $section,
            'auditable_id' => $record->getKey(), 'old_values' => $old, 'new_values' => $new,
        ]);
    }

    public function dashboardData(?int $yearId = null): array
    {
        $yearId ??= AcademicYear::query()->where('is_active', true)->value('id');
        $enrollments = StudentEnrollment::query()->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId)->where('status', 'active'));
        $attendance = Attendance::query()->whereDate('attendance_date', SchoolClock::today())
            ->whereHas('enrollment', fn ($q) => $q->when($yearId, fn ($inner) => $inner->where('academic_year_id', $yearId)));

        return [
            'students' => Student::query()->where('status', 'active')->count(),
            'teachers' => Teacher::query()->where('status', 'active')->count(),
            'classes' => SchoolClass::query()->count(), 'active_enrollments' => $enrollments->count(),
            'today_attendance' => (clone $attendance)->count(),
            'today_present' => (clone $attendance)->where('status', AttendanceStatus::PRESENT->value)->count(),
            'academic_year' => $yearId ? AcademicYear::query()->find($yearId)?->name : null,
        ];
    }
}
