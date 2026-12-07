<?php

namespace Tests\Feature\School;

use App\Enums\SchoolRole;
use App\Models\AuditLog;
use App\Models\Student;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Audit log kini juga mencakup perubahan master data (siswa, guru, kelas, mapel, tahun ajaran). */
class MasterDataAuditTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_creating_a_student_writes_an_audit_entry(): void
    {
        $school = $this->newSchool();
        $admin = $this->memberOf($school);
        $this->actingAs($admin);

        $this->post(route('school.catalog.store', ['section' => 'students']), [
            'student_number' => 'S-1', 'name' => 'Andi', 'gender' => 'male', 'status' => 'active',
        ])->assertSessionHasNoErrors();

        $log = $this->inSchool($school, fn () => AuditLog::query()->where('auditable_type', 'students')->firstOrFail());
        $this->assertSame('created', $log->event);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('S-1', $log->new_values['student_number']);
        $this->assertNull($log->old_values);
    }

    public function test_update_records_only_changed_fields_and_skips_identical_saves(): void
    {
        $school = $this->newSchool();
        $student = $this->inSchool($school, fn () => Student::create([
            'student_number' => 'S-2', 'name' => 'Budi', 'gender' => 'male', 'status' => 'active',
        ]));
        $this->actingAs($this->memberOf($school));
        $payload = ['student_number' => 'S-2', 'name' => 'Budi', 'gender' => 'male', 'status' => 'active'];

        $this->put(route('school.catalog.update', ['section' => 'students', 'id' => $student->id]), $payload)
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $this->inSchool($school, fn () => AuditLog::query()->count()));

        $this->put(route('school.catalog.update', ['section' => 'students', 'id' => $student->id]), [...$payload, 'status' => 'graduated'])
            ->assertSessionHasNoErrors();

        $log = $this->inSchool($school, fn () => AuditLog::query()->firstOrFail());
        $this->assertSame('updated', $log->event);
        $this->assertSame('active', $log->old_values['status']);
        $this->assertSame('graduated', $log->new_values['status']);
        $this->assertSame('Budi', $log->new_values['name']);
    }

    public function test_delete_is_recorded_and_visible_on_the_audit_page(): void
    {
        $school = $this->newSchool();
        $student = $this->inSchool($school, fn () => Student::create([
            'student_number' => 'S-3', 'name' => 'Citra', 'gender' => 'female', 'status' => 'active',
        ]));
        $this->actingAs($this->memberOf($school));

        $this->delete(route('school.catalog.destroy', ['section' => 'students', 'id' => $student->id]))
            ->assertSessionHasNoErrors();

        $this->get(route('school.audit-logs.index', ['type' => 'students']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('audit-log/pages/AuditLogIndex')
                ->has('logs', 1)
                ->where('logs.0.event', 'deleted')
                ->where('logs.0.subject', 'S-3 · Citra')
                ->where('types', fn ($types) => collect($types)->pluck('value')->contains('students')));
    }

    public function test_teacher_cannot_see_master_data_audit_entries(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school, SchoolRole::TEACHER));

        $this->get(route('school.audit-logs.index'))->assertForbidden();
    }
}
