<?php

namespace App\Services\MasterData;

use App\Repositories\MasterData\MasterDataRepository;
use Illuminate\Validation\ValidationException;
use Itmm\EasyRepository\Service;

class MasterDataServiceImplement extends Service
{
    private const PER_PAGE = 20;

    private const CATALOGS = [
        'students' => ['title' => 'Data Siswa', 'description' => 'Kelola identitas dan status siswa.', 'columns' => [
            ['key' => 'student_number', 'label' => 'NIS'], ['key' => 'nisn', 'label' => 'NISN'], ['key' => 'name', 'label' => 'Nama'],
            ['key' => 'gender_label', 'label' => 'Jenis kelamin'], ['key' => 'status_label', 'label' => 'Status'],
        ]],
        'teachers' => ['title' => 'Data Guru', 'description' => 'Kelola profil guru dan hubungkan akun login.', 'columns' => [
            ['key' => 'employee_number', 'label' => 'NIP / ID Pegawai'], ['key' => 'name', 'label' => 'Nama'],
            ['key' => 'email', 'label' => 'Email'], ['key' => 'user_name', 'label' => 'Akun'], ['key' => 'status_label', 'label' => 'Status'],
        ]],
        'classes' => ['title' => 'Data Kelas', 'description' => 'Kelola rombongan belajar dan wali kelas.', 'columns' => [
            ['key' => 'name', 'label' => 'Nama kelas'], ['key' => 'grade_level', 'label' => 'Tingkat'],
            ['key' => 'section', 'label' => 'Rombel'], ['key' => 'homeroom_teacher_name', 'label' => 'Wali kelas'],
        ]],
        'subjects' => ['title' => 'Mata Pelajaran', 'description' => 'Kelola kode dan nama mata pelajaran.', 'columns' => [
            ['key' => 'code', 'label' => 'Kode'], ['key' => 'name', 'label' => 'Mata pelajaran'], ['key' => 'description', 'label' => 'Keterangan'],
        ]],
        'academic-years' => ['title' => 'Tahun Ajaran', 'description' => 'Atur periode dan satu tahun ajaran aktif.', 'columns' => [
            ['key' => 'name', 'label' => 'Tahun ajaran'], ['key' => 'starts_at', 'label' => 'Mulai'], ['key' => 'ends_at', 'label' => 'Selesai'],
            ['key' => 'status_label', 'label' => 'Status'],
        ]],
    ];

    public function __construct(protected MasterDataRepository $mainRepository) {}

    public function dashboard(): array
    {
        return $this->mainRepository->dashboardData();
    }

    public function masterDataOverview(): array
    {
        return $this->mainRepository->masterDataSummary();
    }

    public function profile(): array
    {
        return $this->mainRepository->schoolProfile();
    }

    public function updateProfile(array $data): void
    {
        // Kolom opsional yang dikosongkan dikirim sebagai string kosong oleh
        // form; simpan sebagai null supaya konsisten dengan kolom nullable.
        $data = array_map(
            fn ($value) => $value === '' ? null : $value,
            $data,
        );
        $this->mainRepository->updateSchoolProfile($data);
    }

    public function catalog(string $section, ?string $search = null): array
    {
        abort_unless(isset(self::CATALOGS[$section]), 404);
        $config = self::CATALOGS[$section];
        $fields = match ($section) {
            'students' => [
                $this->field('student_number', 'NIS', 'text', true), $this->field('nisn', 'NISN', 'text'),
                $this->field('name', 'Nama lengkap', 'text', true),
                $this->field('gender', 'Jenis kelamin', 'select', true, [['value' => 'male', 'label' => 'Laki-laki'], ['value' => 'female', 'label' => 'Perempuan']]),
                $this->field('birth_date', 'Tanggal lahir', 'date'), $this->field('phone', 'Nomor telepon', 'text'),
                $this->field('address', 'Alamat', 'textarea'),
                $this->field('status', 'Status', 'select', true, $this->options(['active' => 'Aktif', 'graduated' => 'Lulus', 'transferred' => 'Pindah', 'inactive' => 'Tidak aktif'])),
            ],
            'teachers' => [
                $this->field('employee_number', 'NIP / ID Pegawai', 'text', true), $this->field('name', 'Nama lengkap', 'text', true),
                $this->field('user_id', 'Akun login guru (opsional)', 'select', false, $this->mainRepository->catalogOptions()['teacher_users']),
                $this->field('email', 'Email', 'email'), $this->field('phone', 'Nomor telepon', 'text'), $this->field('address', 'Alamat', 'textarea'),
                $this->field('status', 'Status', 'select', true, $this->options(['active' => 'Aktif', 'inactive' => 'Tidak aktif'])),
            ],
            'classes' => [
                $this->field('name', 'Nama kelas', 'text', true), $this->field('grade_level', 'Tingkat (1–12)', 'number', true),
                $this->field('section', 'Rombel', 'text', true),
                $this->field('homeroom_teacher_id', 'Wali kelas (opsional)', 'select', false, $this->mainRepository->catalogOptions()['teachers']),
            ],
            'subjects' => [
                $this->field('code', 'Kode mata pelajaran', 'text', true), $this->field('name', 'Nama mata pelajaran', 'text', true),
                $this->field('description', 'Keterangan', 'textarea'),
            ],
            'academic-years' => [
                $this->field('name', 'Nama tahun ajaran', 'text', true), $this->field('starts_at', 'Tanggal mulai', 'date', true),
                $this->field('ends_at', 'Tanggal selesai', 'date', true), $this->field('is_active', 'Jadikan tahun ajaran aktif', 'checkbox'),
            ],
        };

        // Semua daftar master dipaginasi + dicari di SQL.
        $page = $this->mainRepository->catalogPage($section, $search, self::PER_PAGE);

        return [...$config, 'section' => $section, 'fields' => $fields,
            'records' => $page->items(), 'search' => $search ?? '',
            'pagination' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
                'total' => $page->total(), 'per_page' => $page->perPage()]];
    }

    public function saveCatalog(string $section, ?int $id, array $data): array
    {
        abort_unless(isset(self::CATALOGS[$section]), 404);
        if ($section === 'classes') {
            $exists = $this->mainRepository->classSectionExists((int) $data['grade_level'], $data['section'], $id);
            if ($exists) {
                throw ValidationException::withMessages(['section' => 'Tingkat dan rombel tersebut sudah terdaftar.']);
            }
        }

        return $this->mainRepository->saveCatalog($section, $id, $data);
    }

    public function deleteCatalog(string $section, int $id): void
    {
        abort_unless(isset(self::CATALOGS[$section]), 404);
        if (! $this->mainRepository->deleteCatalog($section, $id)) {
            throw ValidationException::withMessages(['record' => 'Data tidak dapat dihapus karena masih digunakan oleh data akademik.']);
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
