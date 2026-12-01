<?php

namespace App\Repositories\Landing;

use App\Models\School;
use Itmm\EasyRepository\Repository;

interface LandingRepository extends Repository
{
    public function publicSchool(?int $schoolId): ?School;

    /** @return array{students:int, teachers:int, classes:int, subjects:int} */
    public function publicCounts(int $schoolId): array;
}
