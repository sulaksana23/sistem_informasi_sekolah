<?php

namespace App\Services\Portal;

use Illuminate\Support\Facades\Facade;

class PortalService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PortalServiceImplement::class;
    }
}
