<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_the_root_url_is_public_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('landing/pages/LandingIndex'));
    }

    public function test_dashboard_still_requires_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
