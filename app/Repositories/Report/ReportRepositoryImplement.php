<?php

namespace App\Repositories\Report;

use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;
use Itmm\EasyRepository\Implementations\Eloquent;

class ReportRepositoryImplement extends Eloquent implements ReportRepository
{
    public function __construct(protected StudentEnrollment $model) {}

    public function catalogRecords(string $section): array
    {
        return match ($section) {
            'classes' => SchoolClass::query()->with('homeroomTeacher')->orderBy('grade_level')->orderBy('section')->get()
                ->map(fn (SchoolClass $row) => [
                    'id' => $row->id, 'name' => $row->name, 'grade_level' => $row->grade_level, 'section' => $row->section,
                    'homeroom_teacher_id' => $row->homeroom_teacher_id, 'homeroom_teacher_name' => $row->homeroomTeacher?->name,
                ])->values()->all(),
            'academic-years' => AcademicYear::query()->orderByDesc('starts_at')->get()
                ->map(fn (AcademicYear $row) => [
                    'id' => $row->id, 'name' => $row->name, 'starts_at' => $row->starts_at->format('Y-m-d'),
                    'ends_at' => $row->ends_at->format('Y-m-d'), 'is_active' => $row->is_active,
                    'status_label' => $row->is_active ? 'Aktif' : 'Arsip',
                ])->values()->all(),
            default => [],
        };
    }

    public function reportData(int $yearId, ?int $classId = null): array
    {
        // Satu kueri: hitungan absensi dan rata-rata nilai diambil sebagai
        // subselect agregat (withCount/withAvg), bukan kueri per baris
        // enrollment. Subselect tetap melewati relasi Eloquent sehingga global
        // scope tenant ikut terpasang.
        $rows = StudentEnrollment::query()
            ->with(['student:id,student_number,name', 'schoolClass:id,name'])
            ->withCount('attendances as attendance_count')
            ->withCount(['attendances as present_count' => fn ($query) => $query->where('status', AttendanceStatus::PRESENT->value)])
            ->withCount(['attendances as absent_count' => fn ($query) => $query->whereIn('status', [
                AttendanceStatus::SICK->value, AttendanceStatus::EXCUSED->value, AttendanceStatus::ABSENT->value,
            ])])
            ->withAvg('grades as average_score', DB::raw('(score * 100.0) / max_score'))
            ->where('academic_year_id', $yearId)
            ->where('status', 'active')->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->orderBy('school_class_id')->orderBy('id')->get()->map(fn (StudentEnrollment $row) => [
                'student_id' => $row->student_id,
                'student_number' => $row->student->student_number, 'student_name' => $row->student->name,
                'class_name' => $row->schoolClass->name, 'attendance_count' => (int) $row->attendance_count,
                'present_count' => (int) $row->present_count,
                'absent_count' => (int) $row->absent_count,
                'average_score' => $row->average_score === null ? null : (float) $row->average_score,
            ])->all();
        $averages = array_values(array_filter(array_column($rows, 'average_score'), fn ($value) => $value !== null));

        return [
            'students' => count($rows), 'attendance_records' => array_sum(array_column($rows, 'attendance_count')),
            'present_records' => array_sum(array_column($rows, 'present_count')),
            'absent_records' => array_sum(array_column($rows, 'absent_count')),
            'average_score' => count($averages) ? round(array_sum(array_map('floatval', $averages)) / count($averages), 2) : null,
            'rows' => $rows,
        ];
    }
}
