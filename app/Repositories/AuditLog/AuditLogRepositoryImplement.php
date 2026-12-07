<?php

namespace App\Repositories\AuditLog;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Itmm\EasyRepository\Implementations\Eloquent;

class AuditLogRepositoryImplement extends Eloquent implements AuditLogRepository
{
    public function __construct(protected AuditLog $model) {}

    public function paginate(?string $type, int $perPage): LengthAwarePaginator
    {
        $page = AuditLog::query()->with('user:id,name')
            ->when($type, fn ($query) => $query->where('auditable_type', $type))
            ->latest('id')->paginate($perPage)->withQueryString();

        // Label subjek (siswa + konteks) diambil sekali per tipe, bukan per baris.
        $logs = $page->getCollection();
        $ids = fn (string $type) => $logs->where('auditable_type', $type)->pluck('auditable_id');
        $grades = Grade::query()->with(['enrollment.student:id,name', 'subject:id,name'])
            ->whereIn('id', $ids('grade'))->get()->keyBy('id');
        $attendances = Attendance::query()->with('enrollment.student:id,name')
            ->whereIn('id', $ids('attendance'))->get()->keyBy('id');
        // Master data bisa sudah di-soft delete; label tetap ditampilkan.
        $students = Student::withTrashed()->whereIn('id', $ids('students'))->get(['id', 'student_number', 'name'])->keyBy('id');
        $teachers = Teacher::withTrashed()->whereIn('id', $ids('teachers'))->get(['id', 'employee_number', 'name'])->keyBy('id');
        $classes = SchoolClass::query()->whereIn('id', $ids('classes'))->get(['id', 'name'])->keyBy('id');
        $subjects = Subject::query()->whereIn('id', $ids('subjects'))->get(['id', 'code', 'name'])->keyBy('id');
        $years = AcademicYear::query()->whereIn('id', $ids('academic-years'))->get(['id', 'name'])->keyBy('id');

        $page->setCollection($logs->map(function (AuditLog $log) use ($grades, $attendances, $students, $teachers, $classes, $subjects, $years) {
            $subject = match ($log->auditable_type) {
                'grade' => ($row = $grades->get($log->auditable_id))
                    ? "{$row->enrollment?->student?->name} · {$row->subject?->name} · {$row->assessment_name}" : null,
                'attendance' => ($row = $attendances->get($log->auditable_id))
                    ? "{$row->enrollment?->student?->name} · {$row->attendance_date?->format('Y-m-d')}" : null,
                'students' => ($row = $students->get($log->auditable_id))
                    ? "{$row->student_number} · {$row->name}" : null,
                'teachers' => ($row = $teachers->get($log->auditable_id))
                    ? "{$row->employee_number} · {$row->name}" : null,
                'classes' => ($row = $classes->get($log->auditable_id)) ? $row->name : null,
                'subjects' => ($row = $subjects->get($log->auditable_id))
                    ? "{$row->code} · {$row->name}" : null,
                'academic-years' => ($row = $years->get($log->auditable_id)) ? $row->name : null,
                default => null,
            };

            return [
                'id' => $log->id, 'event' => $log->event, 'type' => $log->auditable_type,
                'subject' => $subject ?? "#{$log->auditable_id}", 'user_name' => $log->user?->name,
                'old_values' => $log->old_values, 'new_values' => $log->new_values,
                'created_at' => $log->created_at?->format('Y-m-d H:i'),
            ];
        }));

        return $page;
    }
}
