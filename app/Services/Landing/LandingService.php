<?php

namespace App\Services\Landing;

use Illuminate\Support\Facades\Facade;

class LandingService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return LandingServiceImplement::class;
    }
}
