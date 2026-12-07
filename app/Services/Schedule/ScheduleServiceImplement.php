<?php

namespace App\Services\Schedule;

use App\Models\LessonSchedule;
use App\Repositories\Schedule\ScheduleRepository;
use Illuminate\Validation\ValidationException;
use Itmm\EasyRepository\Service;

class ScheduleServiceImplement extends Service
{
    public function __construct(protected ScheduleRepository $mainRepository) {}

    public function page(array $filters): array
    {
        $years = $this->mainRepository->yearOptions();
        $classes = $this->mainRepository->classOptions();

        $yearId = isset($filters['academic_year_id']) ? (int) $filters['academic_year_id'] : null;
        if ($yearId !== null && ! collect($years)->contains(fn ($row) => (int) $row['value'] === $yearId)) {
            abort(404);
        }
        $classId = isset($filters['school_class_id']) ? (int) $filters['school_class_id'] : null;
        if ($classId !== null && ! collect($classes)->contains(fn ($row) => (int) $row['value'] === $classId)) {
            abort(404);
        }

        return [
            'years' => $years,
            'classes' => $classes,
            'subjects' => $this->mainRepository->subjectOptions(),
            'teachers' => $this->mainRepository->teacherOptions(),
            'days' => LessonSchedule::dayOptions(),
            'selected_year' => $yearId,
            'selected_class' => $classId,
            'schedules' => $this->mainRepository->schedules($yearId, $classId),
        ];
    }

    public function saveSchedule(?int $id, array $data): LessonSchedule
    {
        $yearId = (int) $data['academic_year_id'];
        $classId = (int) $data['school_class_id'];
        $subjectId = (int) $data['subject_id'];
        $teacherId = isset($data['teacher_id']) && $data['teacher_id'] !== '' ? (int) $data['teacher_id'] : null;

        if (! $this->mainRepository->referencesBelongToSchool($yearId, $classId, $subjectId, $teacherId)) {
            throw ValidationException::withMessages([
                'school_class_id' => 'Tahun ajaran, kelas, mata pelajaran, atau guru bukan milik sekolah ini.',
            ]);
        }

        $conflicts = $this->mainRepository->conflicts(
            $yearId, $classId, $teacherId,
            (int) $data['day_of_week'], $data['starts_at'], $data['ends_at'], $id,
        );
        if ($conflicts !== []) {
            throw ValidationException::withMessages(['starts_at' => implode(' ', $conflicts)]);
        }

        $data['teacher_id'] = $teacherId;
        $data['room'] = ($data['room'] ?? null) === '' ? null : $data['room'];

        return $this->mainRepository->saveSchedule($id, $data);
    }

    public function destroySchedule(int $id): void
    {
        $schedule = $this->mainRepository->findSchedule($id);
        abort_if($schedule === null, 404);
        $this->mainRepository->deleteSchedule($schedule);
    }
}
