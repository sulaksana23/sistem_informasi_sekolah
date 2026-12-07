<?php

namespace App\Services\Calendar;

use Illuminate\Support\Facades\Facade;

class CalendarService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CalendarServiceImplement::class;
    }
}
