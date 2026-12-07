<?php

namespace App\Services\MasterData;

use App\Repositories\MasterData\MasterDataRepository;
use App\Support\SchoolClock;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Itmm\EasyRepository\Service;

class MasterDataServiceImplement extends Service
{
    private const PER_PAGE = 20;

    private const CATALOGS = [
        'students' => ['title' => 'Data Siswa', 'description' => 'Kelola identitas dan status siswa.', 'columns' => [
            ['key' => 'student_number', 'label' => 'NIS'], ['key' => 'nisn', 'label' => 'NISN'], ['key' => 'name', 'label' => 'Nama'],
            ['key' => 'gender_label', 'label' => 'Jenis kelamin'], ['key' => 'status_label', 'label' => 'Status'],
            ['key' => 'user_name', 'label' => 'Akun portal'],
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
                $this->field('user_id', 'Akun portal siswa/wali (opsional)', 'select', false, $this->mainRepository->catalogOptions()['members']),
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

    public function catalogArchive(string $section, ?string $search = null): array
    {
        abort_unless(in_array($section, ['students', 'teachers'], true), 404);
        $config = self::CATALOGS[$section];
        $page = $this->mainRepository->catalogArchivePage($section, $search, self::PER_PAGE);

        return [...$config, 'section' => $section, 'archive' => true,
            'records' => $page->items(), 'search' => $search ?? '',
            'pagination' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
                'total' => $page->total(), 'per_page' => $page->perPage()]];
    }

    public function restoreCatalog(string $section, int $id): void
    {
        abort_unless(in_array($section, ['students', 'teachers'], true), 404);
        $this->mainRepository->restoreCatalog($section, $id);
    }

    /** @return list<string> */
    public static function studentImportHeaders(): array
    {
        return ['student_number', 'nisn', 'name', 'gender', 'birth_date', 'phone', 'address', 'status'];
    }

    /** @return iterable<list<string>> */
    public function studentExportRows(): iterable
    {
        foreach ($this->mainRepository->studentsForExport() as $row) {
            yield array_map(fn ($value) => $this->csvSafe($value), $row);
        }
    }

    public function importStudents(UploadedFile $file): int
    {
        $rows = $this->parseStudentCsv($file);
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Berkas CSV tidak berisi baris data.']);
        }
        if (count($rows) > 1000) {
            throw ValidationException::withMessages(['file' => 'Impor dibatasi 1.000 baris per berkas. Pecah berkas lalu coba lagi.']);
        }

        $numbers = array_values(array_filter(array_column($rows, 'student_number')));
        $nisn = array_values(array_filter(array_column($rows, 'nisn')));
        $existingNumbers = $this->mainRepository->existingStudentNumbers($numbers);
        $existingNisn = $this->mainRepository->existingStudentNisn($nisn);

        $seenNumbers = [];
        $seenNisn = [];
        $valid = [];
        $errors = [];

        foreach ($rows as $row) {
            $line = $row['_line'];
            $invalidDate = (bool) ($row['_invalid_birth_date'] ?? false);
            unset($row['_line'], $row['_invalid_birth_date']);

            $messages = [];
            if (in_array($row['student_number'], $existingNumbers, true)) {
                $messages[] = 'NIS sudah terdaftar.';
            }
            if (isset($seenNumbers[$row['student_number']])) {
                $messages[] = 'NIS duplikat di dalam berkas.';
            }
            $seenNumbers[$row['student_number']] = true;

            if ($row['nisn'] !== null) {
                if (in_array($row['nisn'], $existingNisn, true)) {
                    $messages[] = 'NISN sudah terdaftar.';
                }
                if (isset($seenNisn[$row['nisn']])) {
                    $messages[] = 'NISN duplikat di dalam berkas.';
                }
                $seenNisn[$row['nisn']] = true;
            }

            if ($invalidDate) {
                $messages[] = 'Tanggal lahir tidak dikenali (gunakan YYYY-MM-DD).';
            }

            $validator = Validator::make($row, [
                'student_number' => ['required', 'string', 'max:40'],
                'nisn' => ['nullable', 'string', 'max:20'],
                'name' => ['required', 'string', 'max:255'],
                'gender' => ['required', Rule::in(['male', 'female'])],
                'birth_date' => ['nullable', 'date', 'before_or_equal:'.SchoolClock::today()],
                'phone' => ['nullable', 'string', 'max:30'],
                'address' => ['nullable', 'string', 'max:2000'],
                'status' => ['required', Rule::in(['active', 'graduated', 'transferred', 'inactive'])],
            ]);
            $messages = [...$messages, ...$validator->errors()->all()];

            if ($messages !== []) {
                $errors[] = "Baris {$line}: ".implode(' ', $messages);

                continue;
            }

            $valid[] = $row;
        }

        if ($errors !== []) {
            $shown = array_slice($errors, 0, 10);
            if (count($errors) > 10) {
                $shown[] = '…dan '.(count($errors) - 10).' baris bermasalah lainnya.';
            }

            throw ValidationException::withMessages(['file' => implode(' ', $shown)]);
        }

        try {
            return $this->mainRepository->insertStudents($valid);
        } catch (QueryException) {
            throw ValidationException::withMessages(['file' => 'Impor gagal karena ada nomor yang baru saja dipakai data lain. Muat ulang halaman lalu coba lagi.']);
        }
    }

    /** @return list<array<string, mixed>> */
    private function parseStudentCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'Berkas CSV tidak dapat dibaca.']);
        }

        $firstLine = (string) fgets($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $header = fgetcsv($handle, 0, $delimiter, '"', '');
        if ($header === false || $header === [null]) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => 'Berkas CSV kosong atau tidak memiliki baris header.']);
        }
        $header = array_map(fn ($value) => $this->normalizeStudentHeader((string) $value), $header);
        $missing = array_diff(['student_number', 'name', 'gender', 'status'], $header);
        if ($missing !== []) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => 'Kolom wajib tidak ditemukan: '.implode(', ', $missing).'. Unduh template impor untuk format yang benar.']);
        }
        $positions = array_flip($header);

        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if ($cells === [null]) {
                continue;
            }
            $joined = trim(implode('', array_map(fn ($cell) => (string) $cell, $cells)));
            if ($joined === '') {
                continue;
            }

            $raw = [];
            foreach ($positions as $name => $index) {
                $raw[$name] = trim((string) ($cells[$index] ?? ''));
            }
            $rows[] = [...$this->normalizeStudentRow($raw), '_line' => $line];
        }
        fclose($handle);

        return $rows;
    }

    private function normalizeStudentHeader(string $header): string
    {
        $key = strtolower(trim($header));
        $key = preg_replace('/^\xEF\xBB\xBF/', '', $key) ?? $key;
        $key = str_replace([' ', '-'], '_', $key);

        return [
            'nis' => 'student_number', 'nomor_induk' => 'student_number', 'nomor_induk_siswa' => 'student_number',
            'nama' => 'name', 'nama_lengkap' => 'name',
            'jenis_kelamin' => 'gender', 'jk' => 'gender',
            'tanggal_lahir' => 'birth_date', 'tgl_lahir' => 'birth_date',
            'telepon' => 'phone', 'no_telepon' => 'phone', 'nomor_telepon' => 'phone',
            'alamat' => 'address',
        ][$key] ?? $key;
    }

    /** @param array<string, string> $raw */
    private function normalizeStudentRow(array $raw): array
    {
        $gender = strtolower($raw['gender'] ?? '');
        $status = strtolower($raw['status'] ?? '');
        $birthDate = $this->normalizeDate($raw['birth_date'] ?? '');

        return [
            'student_number' => $raw['student_number'] ?? '',
            'nisn' => ($raw['nisn'] ?? '') !== '' ? $raw['nisn'] : null,
            'name' => $raw['name'] ?? '',
            'gender' => [
                'l' => 'male', 'laki-laki' => 'male', 'laki laki' => 'male', 'pria' => 'male', 'male' => 'male', 'm' => 'male',
                'p' => 'female', 'perempuan' => 'female', 'wanita' => 'female', 'female' => 'female', 'f' => 'female',
            ][$gender] ?? $gender,
            'birth_date' => $birthDate,
            'phone' => ($raw['phone'] ?? '') !== '' ? $raw['phone'] : null,
            'address' => ($raw['address'] ?? '') !== '' ? $raw['address'] : null,
            'status' => [
                'aktif' => 'active', 'active' => 'active',
                'lulus' => 'graduated', 'graduated' => 'graduated',
                'pindah' => 'transferred', 'transferred' => 'transferred',
                'tidak aktif' => 'inactive', 'tidak_aktif' => 'inactive', 'nonaktif' => 'inactive', 'inactive' => 'inactive',
            ][$status] ?? ($status === '' ? 'active' : $status),
            '_invalid_birth_date' => ($raw['birth_date'] ?? '') !== '' && $birthDate === null,
        ];
    }

    private function normalizeDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    private function csvSafe(mixed $value): string
    {
        $text = (string) ($value ?? '');

        // Cegah formula injection saat CSV dibuka di Excel/Sheets.
        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'".$text : $text;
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
