<?php

namespace Tests\Feature\Portal;

use App\Enums\SchoolRole;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PortalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_member_without_a_linked_student_sees_an_explanation(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school, SchoolRole::GUARDIAN));

        $this->get(route('portal.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('portal/pages/PortalIndex')
            ->where('linked', false));
    }

    public function test_linked_student_sees_attendance_grades_and_schedule(): void
    {
        $school = $this->newSchool();
        $guardian = $this->memberOf($school, SchoolRole::GUARDIAN);
        $data = $this->seedAcademic($school);

        [$student, $enrollment] = $this->inSchool($school, function () use ($guardian, $data) {
            $student = Student::query()->where('student_number', 'S-1')->firstOrFail();
            $student->update(['user_id' => $guardian->id]);
            $enrollment = StudentEnrollment::query()->where('student_id', $student->id)->firstOrFail();
            Attendance::create([
                'student_enrollment_id' => $enrollment->id, 'attendance_date' => now()->toDateString(),
                'status' => 'present', 'recorded_by' => $guardian->id,
            ]);
            Grade::create([
                'student_enrollment_id' => $enrollment->id, 'subject_id' => $data['subject']->id,
                'assessment_name' => 'UH 1', 'assessment_date' => now()->toDateString(),
                'score' => 85, 'max_score' => 100, 'recorded_by' => $guardian->id,
            ]);

            return [$student, $enrollment];
        });

        $this->actingAs($guardian)->get(route('portal.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('portal/pages/PortalIndex')
            ->where('linked', true)
            ->where('student.name', $student->name)
            ->where('student.class_name', $data['class']->name)
            ->where('attendance.total', 1)
            ->where('attendance.present', 1)
            ->has('grades', 1)
            ->where('grades.0.subject', 'Matematika')
            ->where('grades.0.average', 85));
    }

    public function test_portal_never_exposes_another_schools_student(): void
    {
        $school = $this->newSchool();
        $other = $this->newSchool();
        $user = $this->memberOf($school, SchoolRole::GUARDIAN);

        $this->inSchool($other, function () use ($user) {
            Student::create([
                'student_number' => 'S-9', 'name' => 'Siswa Lain', 'gender' => 'male',
                'status' => 'active', 'user_id' => $user->id,
            ]);
        });

        $this->actingAs($user)->get(route('portal.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('linked', false));
    }

    public function test_admin_can_link_a_student_account_from_the_catalog(): void
    {
        $school = $this->newSchool();
        $guardian = $this->memberOf($school, SchoolRole::GUARDIAN);
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.catalog.store', ['section' => 'students']), [
            'student_number' => 'S-77', 'name' => 'Siswa Portal', 'gender' => 'female',
            'status' => 'active', 'user_id' => $guardian->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', ['student_number' => 'S-77', 'user_id' => $guardian->id]);
    }

    public function test_one_account_cannot_be_linked_to_two_live_students(): void
    {
        $school = $this->newSchool();
        $guardian = $this->memberOf($school, SchoolRole::GUARDIAN);
        $this->actingAs($this->memberOf($school));

        $payload = ['student_number' => 'S-1', 'name' => 'Satu', 'gender' => 'male', 'status' => 'active', 'user_id' => $guardian->id];
        $this->post(route('school.catalog.store', ['section' => 'students']), $payload)->assertSessionHasNoErrors();
        $this->post(route('school.catalog.store', ['section' => 'students']), [...$payload, 'student_number' => 'S-2', 'name' => 'Dua'])
            ->assertSessionHasErrors('user_id');
    }

    public function test_guardian_role_has_no_management_permissions(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school, SchoolRole::GUARDIAN));

        $this->get(route('school.students.index'))->assertForbidden();
        $this->get(route('school.members.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk();
    }
}
