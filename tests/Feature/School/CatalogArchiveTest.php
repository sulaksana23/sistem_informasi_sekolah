<?php

namespace Tests\Feature\School;

use App\Enums\SchoolRole;
use App\Models\SchoolMembership;
use App\Models\Student;
use App\Models\Teacher;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Arsip siswa/guru yang di-soft delete dan pemulihannya. Nomor unik yang
 * dilepas saat delete harus diambil kembali saat restore; restore ditolak
 * dengan pesan yang jelas bila nomor itu sudah dipakai baris hidup.
 */
class CatalogArchiveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_can_list_archived_students_with_search_and_pagination(): void
    {
        $school = $this->newSchool();
        $this->inSchool($school, function () {
            foreach (range(1, 23) as $i) {
                $student = Student::create([
                    'student_number' => sprintf('S-%03d', $i), 'name' => "Arsip {$i}",
                    'gender' => 'male', 'status' => 'active',
                ]);
                $student->delete();
            }
        });
        $this->actingAs($this->memberOf($school));

        $this->get(route('school.catalog.archive', ['section' => 'students']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('school/pages/SchoolCatalogArchive')
                ->where('archive', true)
                ->has('records', 20)
                ->where('pagination.total', 23)
                ->where('pagination.last_page', 2));

        $this->get(route('school.catalog.archive', ['section' => 'students', 'search' => 'Arsip 7']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('records', 1)
                ->where('records.0.name', 'Arsip 7')
                ->whereNot('records.0.deleted_at', null));
    }

    public function test_admin_can_restore_an_archived_student(): void
    {
        $school = $this->newSchool();
        $student = $this->inSchool($school, function () {
            $row = Student::create(['student_number' => 'S-55', 'name' => 'Pulang', 'gender' => 'male', 'status' => 'active']);
            $row->delete();

            return $row;
        });
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.catalog.restore', ['section' => 'students', 'id' => $student->id]))
            ->assertRedirect(route('school.catalog.archive', ['section' => 'students']))
            ->assertSessionHasNoErrors();

        $this->assertNotSoftDeleted('students', ['id' => $student->id]);
        $this->inSchool($school, function () use ($student) {
            $restored = Student::query()->findOrFail($student->id);
            $this->assertSame(0, (int) $restored->unique_owner);
        });
    }

    public function test_restore_is_rejected_when_the_number_is_used_by_a_live_student(): void
    {
        $school = $this->newSchool();
        $old = $this->inSchool($school, function () {
            $row = Student::create(['student_number' => 'S-66', 'name' => 'Lama', 'gender' => 'male', 'status' => 'active']);
            $row->delete();
            Student::create(['student_number' => 'S-66', 'name' => 'Baru', 'gender' => 'female', 'status' => 'active']);

            return $row;
        });
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.catalog.restore', ['section' => 'students', 'id' => $old->id]))
            ->assertSessionHasErrors('record');
        $this->assertSoftDeleted('students', ['id' => $old->id]);
    }

    public function test_restoring_teacher_unlinks_an_account_that_is_no_longer_a_teacher_member(): void
    {
        $school = $this->newSchool();
        $teacherUser = $this->memberOf($school, SchoolRole::TEACHER);
        $teacher = $this->inSchool($school, function () use ($teacherUser) {
            $row = Teacher::create([
                'employee_number' => 'G-55', 'name' => 'Guru Lepas', 'status' => 'active', 'user_id' => $teacherUser->id,
            ]);
            $row->delete();

            return $row;
        });
        SchoolMembership::query()->where('school_id', $school->id)->where('user_id', $teacherUser->id)->delete();
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.catalog.restore', ['section' => 'teachers', 'id' => $teacher->id]))
            ->assertSessionHasNoErrors();

        $this->assertNotSoftDeleted('teachers', ['id' => $teacher->id]);
        $this->assertDatabaseHas('teachers', ['id' => $teacher->id, 'user_id' => null]);
    }

    public function test_archive_is_limited_to_students_and_teachers_and_requires_management_permission(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school, SchoolRole::TEACHER))
            ->get(route('school.catalog.archive', ['section' => 'students']))
            ->assertForbidden();

        $this->actingAs($this->memberOf($school))
            ->get(route('school.catalog.archive', ['section' => 'classes']))
            ->assertNotFound();
    }

    public function test_archived_rows_from_another_school_are_not_reachable(): void
    {
        $school = $this->newSchool();
        $other = $this->newSchool();
        $foreign = $this->inSchool($other, function () {
            $row = Student::create(['student_number' => 'S-99', 'name' => 'Sekolah Lain', 'gender' => 'male', 'status' => 'active']);
            $row->delete();

            return $row;
        });
        $this->actingAs($this->memberOf($school));

        $this->get(route('school.catalog.archive', ['section' => 'students']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('records', 0));
        $this->post(route('school.catalog.restore', ['section' => 'students', 'id' => $foreign->id]))
            ->assertNotFound();
        $this->assertSoftDeleted('students', ['id' => $foreign->id]);
    }
}
