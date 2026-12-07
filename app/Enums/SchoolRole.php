<?php

namespace App\Enums;

enum SchoolRole: string
{
    case ADMIN = 'admin';
    case STAFF = 'staff';
    case TEACHER = 'teacher';
    case GUARDIAN = 'guardian';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrator',
            self::STAFF => 'Tata Usaha',
            self::TEACHER => 'Guru',
            self::GUARDIAN => 'Wali / Siswa',
        };
    }

    /** Peran yang boleh mengelola sekolah (Gate school.manage). */
    public function canManage(): bool
    {
        return in_array($this, [self::ADMIN, self::STAFF], true);
    }
}
