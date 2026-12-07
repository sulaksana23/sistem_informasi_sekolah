<?php

namespace App\Services\Invitation;

use Illuminate\Support\Facades\Facade;

class InvitationService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return InvitationServiceImplement::class;
    }
}
