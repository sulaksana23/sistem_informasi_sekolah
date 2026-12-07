<?php

namespace App\Services\Schedule;

use Illuminate\Support\Facades\Facade;

class ScheduleService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ScheduleServiceImplement::class;
    }
}
