<?php

namespace Tests\Feature\Landing;

use App\Models\School;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Halaman depan publik hanya membuka profil + angka agregat sekolah yang
 * dipilih, tanpa data pribadi dan tanpa butuh login.
 */
class LandingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_sees_configured_school_profile(): void
    {
        School::create(['name' => 'Sekolah Lain']);
        $school = School::create(['name' => 'SMA Publik', 'headmaster_name' => 'Ibu Kepala']);
        config(['landing.school_id' => $school->id]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('landing/pages/LandingIndex')
                ->where('school.name', 'SMA Publik')
                ->where('school.headmaster_name', 'Ibu Kepala')
                ->where('stats.students', 0)
                ->missing('school.id'));
    }

    public function test_shows_empty_state_without_school(): void
    {
        config(['landing.school_id' => 999999]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('school', null));
    }
}
