<?php

namespace App\Services\Enrollment;

use Illuminate\Support\Facades\Facade;

class EnrollmentService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return EnrollmentServiceImplement::class;
    }
}
