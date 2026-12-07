<?php

namespace App\Enums;

enum AcademicEventType: string
{
    case HOLIDAY = 'holiday';
    case EXAM = 'exam';
    case ACTIVITY = 'activity';
    case MEETING = 'meeting';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::HOLIDAY => 'Hari libur',
            self::EXAM => 'Ujian / asesmen',
            self::ACTIVITY => 'Kegiatan',
            self::MEETING => 'Rapat',
            self::OTHER => 'Lainnya',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $type) => ['value' => $type->value, 'label' => $type->label()], self::cases());
    }
}
