<?php

namespace Tests\Feature\Invitation;

use App\Enums\SchoolRole;
use App\Mail\SchoolInvitationMail;
use App\Models\SchoolInvitation;
use App\Models\SchoolMembership;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
    }

    private function invite(string $email, SchoolRole $role = SchoolRole::TEACHER): array
    {
        $school = $this->newSchool();
        $admin = $this->memberOf($school);
        $this->actingAs($admin);

        $result = InvitationService::invite($school->id, $admin->id, $email, $role);

        return [$school, $result, $admin];
    }

    public function test_admin_sends_invitation_email_for_a_new_address(): void
    {
        [$school, $result] = $this->invite('calon@example.test');

        Mail::assertSent(SchoolInvitationMail::class, fn (SchoolInvitationMail $mail) => $mail->hasTo('calon@example.test'));
        $this->assertSame('calon@example.test', $result['invitation']->email);
        $this->assertSame($school->id, $result['invitation']->school_id);
        $this->assertTrue($result['mailed']);
        // Token mentah tidak disimpan di database.
        $this->assertNotSame($result['token'], $result['invitation']->token);
        $this->assertSame(SchoolInvitation::hashToken($result['token']), $result['invitation']->token);
    }

    public function test_invitation_for_existing_member_is_rejected(): void
    {
        $school = $this->newSchool();
        $admin = $this->memberOf($school);
        $member = $this->memberOf($school, SchoolRole::TEACHER);
        $this->actingAs($admin);

        $this->post(route('school.members.invitations.store'), ['email' => $member->email, 'role' => 'teacher'])
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('school_invitations', 0);
    }

    public function test_member_page_lists_pending_invitations_and_can_revoke(): void
    {
        [$school, $result] = $this->invite('pending@example.test');

        $this->get(route('school.members.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('member/pages/MemberIndex')
            ->has('invitations', 1)
            ->where('invitations.0.email', 'pending@example.test'));

        $this->delete(route('school.members.invitations.destroy', ['id' => $result['invitation']->id]))
            ->assertRedirect(route('school.members.index'));
        $this->assertDatabaseCount('school_invitations', 0);
    }

    public function test_guest_sees_acceptance_page_with_login_and_register_links(): void
    {
        [, $result] = $this->invite('baru@example.test');
        auth()->logout();

        $this->get(route('invitations.show', ['token' => $result['token']]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('invitation/pages/InvitationAccept')
                ->where('email', 'baru@example.test')
                ->where('authenticated', false)
                ->where('school_name', $result['invitation']->school->name));
    }

    public function test_existing_user_accepts_invitation_and_becomes_member(): void
    {
        [$school, $result] = $this->invite('guru@example.test');
        $user = User::factory()->create(['email' => 'guru@example.test']);
        $this->actingAs($user);

        $this->post(route('invitations.accept', ['token' => $result['token']]))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('school_memberships', [
            'school_id' => $school->id, 'user_id' => $user->id, 'role' => 'teacher',
        ]);
        $this->assertNotNull($result['invitation']->fresh()->accepted_at);
    }

    public function test_invitation_can_only_be_used_once(): void
    {
        [, $result] = $this->invite('sekali@example.test');
        $user = User::factory()->create(['email' => 'sekali@example.test']);
        $this->actingAs($user);

        $this->post(route('invitations.accept', ['token' => $result['token']]))->assertRedirect(route('dashboard'));
        $this->post(route('invitations.accept', ['token' => $result['token']]))->assertNotFound();
        $this->get(route('invitations.show', ['token' => $result['token']]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component('invitation/pages/InvitationInvalid'));
    }

    public function test_user_with_different_email_cannot_accept(): void
    {
        [$school, $result] = $this->invite('dituju@example.test');
        $other = User::factory()->create(['email' => 'orang.lain@example.test']);
        $this->actingAs($other);

        $this->post(route('invitations.accept', ['token' => $result['token']]))
            ->assertSessionHasErrors('invitation');
        $this->assertSame(0, SchoolMembership::query()->where('school_id', $school->id)->where('user_id', $other->id)->count());
    }

    public function test_expired_invitation_is_not_valid(): void
    {
        [, $result] = $this->invite('lama@example.test');
        $result['invitation']->forceFill(['expires_at' => now()->subDay()])->save();

        $this->get(route('invitations.show', ['token' => $result['token']]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component('invitation/pages/InvitationInvalid'));
        $this->assertNull(InvitationService::findValid($result['token']));
    }

    public function test_register_with_invitation_creates_account_and_membership(): void
    {
        [$school, $result] = $this->invite('daftar@example.test', SchoolRole::STAFF);
        auth()->logout();

        $this->get(route('register', ['invitation' => $result['token']]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('auth/pages/AuthRegister')
                ->where('invited_email', 'daftar@example.test'));

        $this->post(route('register.store'), [
            'name' => 'Akun Baru',
            'email' => 'daftar@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'invitation' => $result['token'],
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'daftar@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('school_memberships', [
            'school_id' => $school->id, 'user_id' => $user->id, 'role' => 'staff',
        ]);
        $this->assertNotNull($result['invitation']->fresh()->accepted_at);
    }

    public function test_register_with_invitation_rejects_a_different_email_before_creating_account(): void
    {
        [, $result] = $this->invite('benar@example.test');
        auth()->logout();

        $this->post(route('register.store'), [
            'name' => 'Salah Email',
            'email' => 'salah@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'invitation' => $result['token'],
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'salah@example.test']);
        $this->assertGuest();
    }

    public function test_only_admin_can_send_invitations(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school, SchoolRole::TEACHER));

        $this->post(route('school.members.invitations.store'), ['email' => 'x@example.test', 'role' => 'teacher'])
            ->assertForbidden();
    }

    public function test_invitation_is_tenant_scoped_when_revoked(): void
    {
        [, $result] = $this->invite('tenant@example.test');
        $otherSchool = $this->newSchool();
        $this->actingAs($this->memberOf($otherSchool));

        $this->delete(route('school.members.invitations.destroy', ['id' => $result['invitation']->id]))
            ->assertNotFound();
        $this->assertDatabaseCount('school_invitations', 1);
    }
}
