<?php

namespace App\Services\Landing;

use App\Repositories\Landing\LandingRepository;
use Itmm\EasyRepository\Service;

/**
 * Halaman depan publik: hanya field profil yang memang untuk umum + angka
 * agregat. Jangan menambahkan data pribadi siswa/guru ke sini.
 */
class LandingServiceImplement extends Service
{
    public function __construct(protected LandingRepository $mainRepository) {}

    public function page(): array
    {
        $configured = config('landing.school_id');
        $school = $this->mainRepository->publicSchool(is_numeric($configured) ? (int) $configured : null);

        if ($school === null) {
            return ['school' => null, 'stats' => null];
        }

        return [
            'school' => [
                'name' => $school->name,
                'npsn' => $school->npsn,
                'level_label' => $school->level?->label(),
                'status_label' => $school->status?->label(),
                'accreditation' => $school->accreditation,
                'address' => $school->address,
                'phone' => $school->phone,
                'email' => $school->email,
                'website' => $school->website,
                'headmaster_name' => $school->headmaster_name,
                'founded_year' => $school->founded_year === null ? null : (int) $school->founded_year,
                'description' => $school->description,
            ],
            'stats' => $this->mainRepository->publicCounts($school->id),
        ];
    }
}
