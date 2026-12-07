<?php

namespace App\Services\Attendance;

use App\Models\User;
use App\Repositories\Attendance\AttendanceRepository;
use App\Support\SchoolClock;
use Illuminate\Validation\ValidationException;
use Itmm\EasyRepository\Service;

class AttendanceServiceImplement extends Service
{
    public function __construct(protected AttendanceRepository $mainRepository) {}

    public function attendancePage(User $user, array $filters): array
    {
        $years = $this->yearOptions();
        $yearId = (int) ($filters['academic_year_id'] ?? $this->activeYearId($years));
        $classes = $this->mainRepository->availableClasses($user, $yearId ?: null);
        $classId = (int) ($filters['school_class_id'] ?? ($classes[0]['value'] ?? 0));
        if ($classId && ! collect($classes)->contains(fn ($row) => (int) $row['value'] === $classId)) {
            abort(403);
        }
        $date = $filters['attendance_date'] ?? SchoolClock::today();
        $roster = $classId && $yearId ? $this->mainRepository->attendanceRoster($classId, $yearId, $date) : [];

        return [
            'years' => $years, 'classes' => $classes, 'selected_year' => $yearId ?: null,
            'selected_class' => $classId ?: null, 'selected_date' => $date,
            'students' => $roster, 'statuses' => $this->options(['present' => 'Hadir', 'sick' => 'Sakit', 'excused' => 'Izin', 'absent' => 'Alpa']),
        ];
    }

    /**
     * Rekap bulanan per kelas: jumlah hadir/sakit/izin/alpa tiap siswa.
     */
    public function recapPage(User $user, array $filters): array
    {
        $years = $this->yearOptions();
        $yearId = (int) ($filters['academic_year_id'] ?? $this->activeYearId($years));
        $classes = $this->mainRepository->availableClasses($user, $yearId ?: null);
        $classId = (int) ($filters['school_class_id'] ?? ($classes[0]['value'] ?? 0));
        if ($classId && ! collect($classes)->contains(fn ($row) => (int) $row['value'] === $classId)) {
            abort(403);
        }
        $month = (string) ($filters['month'] ?? substr(SchoolClock::today(), 0, 7));
        if (preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            $month = substr(SchoolClock::today(), 0, 7);
        }

        $recap = $classId && $yearId ? $this->mainRepository->monthlyRecap($classId, $yearId, $month) : [
            'rows' => [], 'days_recorded' => 0, 'totals' => ['present' => 0, 'sick' => 0, 'excused' => 0, 'absent' => 0],
        ];

        return [
            'years' => $years, 'classes' => $classes,
            'selected_year' => $yearId ?: null, 'selected_class' => $classId ?: null, 'selected_month' => $month,
            ...$recap,
        ];
    }

    public function saveAttendance(User $user, array $data): void
    {
        $classId = (int) $data['school_class_id'];
        $yearId = (int) $data['academic_year_id'];
        abort_unless($this->mainRepository->teacherCanAccess($user, $classId, $yearId), 403);
        $expected = collect($this->mainRepository->attendanceRoster($classId, $yearId, $data['attendance_date']))->pluck('enrollment_id')->map(fn ($id) => (int) $id)->sort()->values();
        $provided = collect($data['students'])->pluck('enrollment_id')->map(fn ($id) => (int) $id)->sort()->values();
        if ($expected->all() !== $provided->all()) {
            throw ValidationException::withMessages(['students' => 'Daftar siswa berubah. Muat ulang halaman sebelum menyimpan absensi.']);
        }
        if (! $this->mainRepository->classAndYearShareTenant($classId, $yearId)) {
            throw ValidationException::withMessages(['school_class_id' => 'Kelas dan tahun ajaran bukan milik sekolah aktif.']);
        }
        $this->mainRepository->saveAttendance($classId, $yearId, $data['attendance_date'], $data['students'], $user->id);
    }

    private function yearOptions(): array
    {
        return collect($this->mainRepository->catalogRecords('academic-years'))->map(fn ($row) => [
            'value' => $row['id'], 'label' => $row['name'], 'active' => $row['is_active'],
        ])->all();
    }

    private function activeYearId(array $years): ?int
    {
        foreach ($years as $year) {
            if ($year['active']) {
                return (int) $year['value'];
            }
        }

        return isset($years[0]) ? (int) $years[0]['value'] : null;
    }

    private function options(array $map): array
    {
        return collect($map)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->all();
    }
}
