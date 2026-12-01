<?php

namespace App\Services\Grade;

use Illuminate\Support\Facades\Facade;

class GradeService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return GradeServiceImplement::class;
    }
}
