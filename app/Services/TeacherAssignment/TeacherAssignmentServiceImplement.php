<?php

namespace App\Services\TeacherAssignment;

use App\Repositories\TeacherAssignment\TeacherAssignmentRepository;
use Illuminate\Validation\ValidationException;
use Itmm\EasyRepository\Service;

class TeacherAssignmentServiceImplement extends Service
{
    public function __construct(protected TeacherAssignmentRepository $mainRepository) {}

    public function relationPage(?int $yearId = null): array
    {
        $data = $this->mainRepository->relationData($yearId);

        return [
            'title' => 'Penugasan Guru', 'description' => 'Hubungkan guru, kelas, mata pelajaran, dan tahun ajaran.', 'type' => 'teacher-assignments',
            'fields' => [
                $this->field('teacher_id', 'Guru', 'select', true, $data['teachers']),
                $this->field('school_class_id', 'Kelas', 'select', true, $data['classes']),
                $this->field('subject_id', 'Mata pelajaran', 'select', true, $data['subjects']),
                $this->field('academic_year_id', 'Tahun ajaran', 'select', true, $data['years']),
            ],
            'columns' => [['key' => 'teacher', 'label' => 'Guru'], ['key' => 'class', 'label' => 'Kelas'],
                ['key' => 'subject', 'label' => 'Mata pelajaran'], ['key' => 'year', 'label' => 'Tahun ajaran']],
            'records' => $data['records'], 'year_options' => $data['years'], 'selected_year' => $yearId,
        ];
    }

    public function saveTeacherAssignment(array $data): void
    {
        if (! $this->mainRepository->assignmentInputsShareTenant(
            (int) $data['teacher_id'], (int) $data['school_class_id'], (int) $data['subject_id'], (int) $data['academic_year_id'], )) {
            throw ValidationException::withMessages(['academic_year_id' => 'Guru, kelas, mata pelajaran, dan tahun ajaran bukan milik sekolah yang sama.']);
        }
        $this->mainRepository->storeTeacherAssignment($data);
    }

    public function deleteTeacherAssignment(int $id): void
    {
        if (! $this->mainRepository->deleteTeacherAssignment($id)) {
            throw ValidationException::withMessages(['record' => 'Penugasan tidak dapat dihapus karena sudah memiliki nilai.']);
        }
    }

    private function field(string $name, string $label, string $type, bool $required = false, array $options = []): array
    {
        return ['name' => $name, 'label' => $label, 'type' => $type, 'required' => $required, 'options' => $options];
    }
}
