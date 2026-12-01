<?php

namespace App\Services\Enrollment;

use App\Repositories\Enrollment\EnrollmentRepository;
use Illuminate\Validation\ValidationException;
use Itmm\EasyRepository\Service;

class EnrollmentServiceImplement extends Service
{
    public function __construct(protected EnrollmentRepository $mainRepository) {}

    public function relationPage(?int $yearId = null): array
    {
        $data = $this->mainRepository->relationData($yearId);

        return [
            'title' => 'Penempatan Siswa', 'description' => 'Tempatkan siswa pada kelas dan tahun ajaran.', 'type' => 'enrollments',
            'fields' => [
                $this->field('student_id', 'Siswa', 'select', true, $data['students']),
                $this->field('school_class_id', 'Kelas', 'select', true, $data['classes']),
                $this->field('academic_year_id', 'Tahun ajaran', 'select', true, $data['years']),
                $this->field('enrolled_at', 'Tanggal masuk', 'date', true),
                $this->field('status', 'Status', 'select', true, $this->options(['active' => 'Aktif', 'completed' => 'Selesai', 'transferred' => 'Pindah'])),
            ],
            'columns' => [['key' => 'student', 'label' => 'Siswa'], ['key' => 'class', 'label' => 'Kelas'],
                ['key' => 'year', 'label' => 'Tahun ajaran'], ['key' => 'enrolled_at', 'label' => 'Tanggal masuk'], ['key' => 'status', 'label' => 'Status']],
            'records' => $data['records'], 'year_options' => $data['years'], 'selected_year' => $yearId,
        ];
    }

    public function saveEnrollment(array $data): void
    {
        if (! $this->mainRepository->enrollmentInputsShareTenant((int) $data['student_id'], (int) $data['school_class_id'], (int) $data['academic_year_id'])) {
            throw ValidationException::withMessages(['academic_year_id' => 'Siswa, kelas, dan tahun ajaran bukan milik sekolah yang sama.']);
        }
        $this->mainRepository->storeEnrollment($data);
    }

    public function deleteEnrollment(int $id): void
    {
        if (! $this->mainRepository->deleteEnrollment($id)) {
            throw ValidationException::withMessages(['record' => 'Penempatan tidak dapat dihapus karena sudah memiliki absensi atau nilai.']);
        }
    }

    private function options(array $map): array
    {
        return collect($map)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->all();
    }

    private function field(string $name, string $label, string $type, bool $required = false, array $options = []): array
    {
        return ['name' => $name, 'label' => $label, 'type' => $type, 'required' => $required, 'options' => $options];
    }
}
