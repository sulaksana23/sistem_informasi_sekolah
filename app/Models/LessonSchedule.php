<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['academic_year_id', 'school_class_id', 'subject_id', 'teacher_id', 'day_of_week', 'starts_at', 'ends_at', 'room'])]
class LessonSchedule extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return ['day_of_week' => 'integer'];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /** Label hari dari nomor ISO (1 = Senin … 7 = Minggu). */
    public static function dayLabel(int $day): string
    {
        return [
            1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
            5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
        ][$day] ?? '—';
    }

    /** @return list<array{value: int, label: string}> */
    public static function dayOptions(): array
    {
        return array_map(
            fn (int $day) => ['value' => $day, 'label' => self::dayLabel($day)],
            range(1, 6),
        );
    }
}
