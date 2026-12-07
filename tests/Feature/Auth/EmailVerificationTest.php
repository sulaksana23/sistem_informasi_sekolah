<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Verifikasi email bersifat opsional (EMAIL_VERIFICATION_REQUIRED). Default
 * mati supaya instalasi lama tidak berubah; saat dinyalakan, area sekolah
 * menuntut email terverifikasi.
 */
class EmailVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_verification_is_not_required_by_default(): void
    {
        $this->assertFalse(config('auth.verification.required'));

        $user = $this->memberOf($this->newSchool());
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_unverified_user_is_redirected_to_notice_when_required(): void
    {
        config(['auth.verification.required' => true]);
        $user = $this->memberOf($this->newSchool());
        $user->forceFill(['email_verified_at' => null])->save();
        $this->assertFalse($user->hasVerifiedEmail());

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get(route('verification.notice'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('auth/pages/AuthVerifyEmail')
                ->where('email', $user->email));
    }

    public function test_verified_user_can_open_the_app_when_required(): void
    {
        config(['auth.verification.required' => true]);
        $user = $this->memberOf($this->newSchool());
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_signed_link_verifies_the_email(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_tampered_link_is_rejected(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($user)->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1('wrong')]))
            ->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_user_can_resend_the_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email_verified_at' => null]);

        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();

        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
