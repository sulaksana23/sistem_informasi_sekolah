<?php

namespace App\Services\TeacherAssignment;

use Illuminate\Support\Facades\Facade;

class TeacherAssignmentService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TeacherAssignmentServiceImplement::class;
    }
}
