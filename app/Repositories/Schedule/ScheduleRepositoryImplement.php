<?php

namespace App\Repositories\Schedule;

use App\Models\AcademicYear;
use App\Models\LessonSchedule;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use Itmm\EasyRepository\Implementations\Eloquent;

class ScheduleRepositoryImplement extends Eloquent implements ScheduleRepository
{
    public function __construct(protected LessonSchedule $model) {}

    public function yearOptions(): array
    {
        return AcademicYear::query()->orderByDesc('starts_at')->get()
            ->map(fn (AcademicYear $row) => ['value' => $row->id, 'label' => $row->name])->all();
    }

    public function classOptions(): array
    {
        return SchoolClass::query()->orderBy('grade_level')->orderBy('section')->get()
            ->map(fn (SchoolClass $row) => ['value' => $row->id, 'label' => $row->name])->all();
    }

    public function subjectOptions(): array
    {
        return Subject::query()->orderBy('name')->get()
            ->map(fn (Subject $row) => ['value' => $row->id, 'label' => $row->name])->all();
    }

    public function teacherOptions(): array
    {
        return Teacher::query()->where('status', 'active')->orderBy('name')->get()
            ->map(fn (Teacher $row) => ['value' => $row->id, 'label' => $row->name])->all();
    }

    public function schedules(?int $yearId, ?int $classId): array
    {
        return LessonSchedule::query()
            ->with(['schoolClass:id,name', 'subject:id,name', 'teacher:id,name', 'academicYear:id,name'])
            ->when($yearId, fn ($query) => $query->where('academic_year_id', $yearId))
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->orderBy('day_of_week')->orderBy('starts_at')
            ->get()
            ->map(fn (LessonSchedule $row) => [
                'id' => $row->id,
                'academic_year_id' => $row->academic_year_id,
                'year_name' => $row->academicYear?->name,
                'school_class_id' => $row->school_class_id,
                'class_name' => $row->schoolClass?->name,
                'subject_id' => $row->subject_id,
                'subject_name' => $row->subject?->name,
                'teacher_id' => $row->teacher_id,
                'teacher_name' => $row->teacher?->name,
                'day_of_week' => $row->day_of_week,
                'day_label' => LessonSchedule::dayLabel($row->day_of_week),
                'starts_at' => substr((string) $row->starts_at, 0, 5),
                'ends_at' => substr((string) $row->ends_at, 0, 5),
                'room' => $row->room,
            ])->all();
    }

    public function findSchedule(int $id): ?LessonSchedule
    {
        return LessonSchedule::query()->find($id);
    }

    public function referencesBelongToSchool(int $yearId, int $classId, int $subjectId, ?int $teacherId): bool
    {
        $year = AcademicYear::query()->whereKey($yearId)->exists();
        $class = SchoolClass::query()->whereKey($classId)->exists();
        $subject = Subject::query()->whereKey($subjectId)->exists();
        $teacher = $teacherId === null || Teacher::query()->whereKey($teacherId)->exists();

        return $year && $class && $subject && $teacher;
    }

    public function conflicts(int $yearId, int $classId, ?int $teacherId, int $day, string $startsAt, string $endsAt, ?int $exceptId): array
    {
        $overlapping = fn ($query) => $query
            ->where('academic_year_id', $yearId)
            ->where('day_of_week', $day)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->when($exceptId, fn ($inner) => $inner->where('id', '!=', $exceptId));

        $messages = [];

        $classConflict = LessonSchedule::query()->with('subject:id,name')
            ->where(fn ($query) => $overlapping($query)->where('school_class_id', $classId))
            ->first();
        if ($classConflict !== null) {
            $messages[] = 'Kelas ini sudah punya jadwal '.$classConflict->subject?->name.' pukul '
                .substr((string) $classConflict->starts_at, 0, 5).'–'.substr((string) $classConflict->ends_at, 0, 5).'.';
        }

        if ($teacherId !== null) {
            $teacherConflict = LessonSchedule::query()->with(['subject:id,name', 'schoolClass:id,name'])
                ->where(fn ($query) => $overlapping($query)->where('teacher_id', $teacherId))
                ->first();
            if ($teacherConflict !== null) {
                $messages[] = 'Guru sudah mengajar '.$teacherConflict->subject?->name.' di '
                    .$teacherConflict->schoolClass?->name.' pada jam tersebut.';
            }
        }

        return $messages;
    }

    public function saveSchedule(?int $id, array $data): LessonSchedule
    {
        $schedule = $id !== null ? LessonSchedule::query()->findOrFail($id) : new LessonSchedule;
        $schedule->fill($data)->save();

        return $schedule;
    }

    public function deleteSchedule(LessonSchedule $schedule): void
    {
        $schedule->delete();
    }
}
