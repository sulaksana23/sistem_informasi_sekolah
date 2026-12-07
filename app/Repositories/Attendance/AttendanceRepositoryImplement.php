<?php

namespace App\Repositories\Attendance;

use App\Enums\SchoolRole;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Itmm\EasyRepository\Implementations\Eloquent;

class AttendanceRepositoryImplement extends Eloquent implements AttendanceRepository
{
    public function __construct(protected Attendance $model) {}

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

    public function attendanceRoster(int $classId, int $yearId, string $date): array
    {
        return StudentEnrollment::query()->with(['student', 'attendances' => fn ($q) => $q->whereDate('attendance_date', $date)])
            ->where('school_class_id', $classId)->where('academic_year_id', $yearId)->where('status', 'active')->orderBy('id')->get()
            ->map(function (StudentEnrollment $row) {
                $attendance = $row->attendances->first();

                return [
                    'enrollment_id' => $row->id, 'student_number' => $row->student->student_number,
                    'name' => $row->student->name, 'status' => $attendance?->status->value ?? 'present', 'note' => $attendance?->note ?? '',
                ];
            })->all();
    }

    public function classAndYearShareTenant(int $classId, int $yearId): bool
    {
        $schoolId = TenantContext::active()->schoolId();

        return $schoolId !== null
            && SchoolClass::query()->whereKey($classId)->where('school_id', $schoolId)->exists()
            && AcademicYear::query()->whereKey($yearId)->where('school_id', $schoolId)->exists();
    }

    public function saveAttendance(int $classId, int $yearId, string $date, array $students, int $userId): void
    {
        DB::transaction(function () use ($date, $students, $userId) {
            foreach ($students as $row) {
                // whereDate: kolom date bisa tersimpan sebagai datetime di driver tertentu (SQLite).
                $record = Attendance::query()->where('student_enrollment_id', $row['enrollment_id'])
                    ->whereDate('attendance_date', $date)->first()
                    ?? new Attendance(['student_enrollment_id' => $row['enrollment_id'], 'attendance_date' => $date]);
                $old = $record->exists ? ['status' => $record->status->value, 'note' => $record->note] : null;
                $record->fill(['status' => $row['status'], 'note' => ($row['note'] ?? '') === '' ? null : $row['note'], 'recorded_by' => $userId]);
                $new = ['status' => $row['status'], 'note' => $record->note];
                if ($old === $new) {
                    continue;
                }
                $record->save();
                $this->audit($userId, $old === null ? 'created' : 'updated', 'attendance', $record->id, $old, $new);
            }
        });
    }

    public function monthlyRecap(int $classId, int $yearId, string $month): array
    {
        $start = $month.'-01';
        $end = date('Y-m-t', strtotime($start));

        $enrollments = StudentEnrollment::query()
            ->with('student:id,student_number,name')
            ->where('school_class_id', $classId)
            ->where('academic_year_id', $yearId)
            ->orderBy('id')
            ->get();

        $counts = Attendance::query()
            ->whereIn('student_enrollment_id', $enrollments->pluck('id'))
            ->whereBetween('attendance_date', [$start, $end])
            ->get(['student_enrollment_id', 'status', 'attendance_date'])
            ->groupBy('student_enrollment_id');

        $totals = ['present' => 0, 'sick' => 0, 'excused' => 0, 'absent' => 0];
        $days = [];

        $rows = $enrollments->map(function (StudentEnrollment $enrollment) use ($counts, &$totals, &$days) {
            $records = $counts->get($enrollment->id, collect());
            $byStatus = ['present' => 0, 'sick' => 0, 'excused' => 0, 'absent' => 0];
            foreach ($records as $record) {
                $status = $record->status->value;
                $byStatus[$status] = ($byStatus[$status] ?? 0) + 1;
                $days[$record->attendance_date->format('Y-m-d')] = true;
            }
            foreach ($byStatus as $status => $count) {
                $totals[$status] += $count;
            }
            $recorded = array_sum($byStatus);

            return [
                'enrollment_id' => $enrollment->id,
                'student_number' => $enrollment->student->student_number,
                'student_name' => $enrollment->student->name,
                'present' => $byStatus['present'],
                'sick' => $byStatus['sick'],
                'excused' => $byStatus['excused'],
                'absent' => $byStatus['absent'],
                'recorded' => $recorded,
                'attendance_rate' => $recorded === 0 ? null : round($byStatus['present'] * 100 / $recorded, 2),
            ];
        })->all();

        return ['rows' => $rows, 'days_recorded' => count($days), 'totals' => $totals];
    }

    private function audit(int $userId, string $event, string $type, int $id, ?array $old, array $new): void
    {
        AuditLog::query()->create([
            'user_id' => $userId, 'event' => $event, 'auditable_type' => $type,
            'auditable_id' => $id, 'old_values' => $old, 'new_values' => $new,
        ]);
    }
}
