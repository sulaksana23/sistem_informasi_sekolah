<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Profil akun: user hanya bisa melihat & mengubah akunnya sendiri, email tetap
 * unik, dan ganti kata sandi wajib menyertakan kata sandi lama.
 */
class ProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('profile.index'))->assertRedirect(route('login'));
    }

    public function test_page_renders_own_profile_and_memberships(): void
    {
        $this->actingAsSchoolMember()
            ->get(route('profile.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('profile/pages/ProfileIndex')
                ->where('profile.email', Auth::user()->email)
                ->has('memberships', 1)
                ->where('memberships.0.role', 'admin'));
    }

    public function test_user_can_update_name_and_email(): void
    {
        $this->actingAsSchoolMember()
            ->put(route('profile.update'), ['name' => 'Nama Baru', 'email' => ' BARU@Example.TEST '])
            ->assertRedirect(route('profile.index'))
            ->assertSessionHasNoErrors();

        $user = Auth::user()->fresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('baru@example.test', $user->email);
    }

    public function test_email_must_be_unique(): void
    {
        $other = User::factory()->create();

        $this->actingAsSchoolMember()
            ->put(route('profile.update'), ['name' => 'X', 'email' => $other->email])
            ->assertSessionHasErrors('email');
    }

    public function test_password_change_requires_current_password(): void
    {
        $this->actingAsSchoolMember()
            ->put(route('profile.password.update'), [
                'current_password' => 'salah-sekali1',
                'password' => 'BaruSekali123',
                'password_confirmation' => 'BaruSekali123',
            ])
            ->assertSessionHasErrors('current_password');
    }

    public function test_user_can_change_password(): void
    {
        $this->actingAsSchoolMember()
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'BaruSekali123',
                'password_confirmation' => 'BaruSekali123',
            ])
            ->assertRedirect(route('profile.index'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('BaruSekali123', Auth::user()->fresh()->password));
    }

    /**
     * Akun hasil pendaftaran mandiri belum punya keanggotaan sekolah. Profil
     * akun hanya butuh `auth`, jadi middleware tenant tidak boleh mengalihkan
     * mereka ke /no-school saat membuka /profile (dulu: 302 ke no-school).
     */
    public function test_memberless_user_can_open_profile_and_change_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('password')]);

        $this->actingAs($user)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('profile/pages/ProfileIndex')
                ->has('memberships', 0)
                ->where('active_school_id', null));

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'BaruSekali123',
                'password_confirmation' => 'BaruSekali123',
            ])
            ->assertRedirect(route('profile.index'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('BaruSekali123', $user->fresh()->password));
    }
}
