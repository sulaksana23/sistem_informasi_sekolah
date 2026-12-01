<?php

namespace App\Services\Report;

use Illuminate\Support\Facades\Facade;

class ReportService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ReportServiceImplement::class;
    }
}
