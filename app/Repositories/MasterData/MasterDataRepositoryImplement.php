<?php

namespace App\Repositories\MasterData;

use App\Enums\AttendanceStatus;
use App\Enums\SchoolRole;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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

    private function catalogQuery(string $section, ?string $search): Builder
    {
        $term = $search === null || trim($search) === '' ? null : '%'.addcslashes(trim($search), '%_\\').'%';
        $like = fn (array $columns) => fn (Builder $query) => $query->where(function (Builder $inner) use ($columns, $term) {
            foreach ($columns as $column) {
                $inner->orWhere($column, 'like', $term);
            }
        });

        return match ($section) {
            'students' => Student::query()->when($term, $like(['student_number', 'nisn', 'name']))->orderBy('student_number'),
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
                'id' => $row->id, 'student_number' => $row->student_number, 'nisn' => $row->nisn,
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
        return [
            'teachers' => Teacher::query()->where('status', 'active')->orderBy('name')->get()
                ->map(fn (Teacher $row) => ['value' => $row->id, 'label' => "{$row->employee_number} · {$row->name}"])->all(),
            // Daftar akun yang menjadi anggota peran teacher pada sekolah aktif.
            'teacher_users' => User::query()->whereHas('memberships', fn ($q) => $q
                ->where('school_id', TenantContext::active()->schoolId())->where('role', SchoolRole::TEACHER->value))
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
            $record->fill($data);
            $record->save();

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
        $record->delete();

        return true;
    }

    public function dashboardData(?int $yearId = null): array
    {
        $yearId ??= AcademicYear::query()->where('is_active', true)->value('id');
        $enrollments = StudentEnrollment::query()->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId)->where('status', 'active'));
        $attendance = Attendance::query()->whereDate('attendance_date', now()->toDateString())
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
