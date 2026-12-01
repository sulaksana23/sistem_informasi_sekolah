<?php

namespace App\Services\Profile;

use Illuminate\Support\Facades\Facade;

class ProfileService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ProfileServiceImplement::class;
    }
}
