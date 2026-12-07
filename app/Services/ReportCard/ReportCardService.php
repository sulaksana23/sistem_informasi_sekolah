<?php

namespace App\Services\ReportCard;

use Illuminate\Support\Facades\Facade;

class ReportCardService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ReportCardServiceImplement::class;
    }
}
