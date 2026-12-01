<?php

namespace App\Services\Attendance;

use Illuminate\Support\Facades\Facade;

class AttendanceService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AttendanceServiceImplement::class;
    }
}
