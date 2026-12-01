<?php

namespace App\Services\MasterData;

use Illuminate\Support\Facades\Facade;

class MasterDataService extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return MasterDataServiceImplement::class;
    }
}
