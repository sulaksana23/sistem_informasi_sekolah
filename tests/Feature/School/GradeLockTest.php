<?php

namespace Tests\Feature\School;

use App\Enums\SchoolRole;
use Tests\TestCase;

/**
 * Kebijakan kunci nilai per sekolah: setelah N hari sejak tanggal asesmen,
 * guru tidak dapat menyimpan nilai lagi; admin/tata usaha tetap dapat
 * mengoreksi. NULL berarti kebijakan mati (perilaku lama).
 */
class GradeLockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function payload(array $data, string $date): array
    {
        return [
            'school_class_id' => $data['class']->id, 'academic_year_id' => $data['year']->id,
            'subject_id' => $data['subject']->id, 'assessment_name' => 'UH 1',
            'assessment_date' => $date, 'max_score' => 100,
            'students' => array_map(fn ($e) => ['enrollment_id' => $e->id, 'score' => 80, 'note' => ''], $data['enrollments']),
        ];
    }

    public function test_teacher_cannot_save_grades_older_than_the_lock_window(): void
    {
        $school = $this->newSchool();
        $school->update(['grade_lock_after_days' => 7]);
        $teacherUser = $this->memberOf($school, SchoolRole::TEACHER);
        $data = $this->seedAcademic($school, $teacherUser);
        $this->actingAs($teacherUser);

        $this->post(route('school.grades.store'), $this->payload($data, now()->subDays(30)->toDateString()))
            ->assertSessionHasErrors('students');
        $this->assertDatabaseCount('grades', 0);

        $this->post(route('school.grades.store'), $this->payload($data, now()->subDays(2)->toDateString()))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('grades', 2);
    }

    public function test_admin_can_still_correct_locked_grades(): void
    {
        $school = $this->newSchool();
        $school->update(['grade_lock_after_days' => 7]);
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.grades.store'), $this->payload($data, now()->subDays(30)->toDateString()))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('grades', 2);
    }

    public function test_lock_is_disabled_when_the_school_leaves_it_empty(): void
    {
        $school = $this->newSchool();
        $teacherUser = $this->memberOf($school, SchoolRole::TEACHER);
        $data = $this->seedAcademic($school, $teacherUser);
        $this->actingAs($teacherUser);

        $this->post(route('school.grades.store'), $this->payload($data, now()->subDays(90)->toDateString()))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('grades', 2);
    }

    public function test_grade_page_reports_lock_state_for_teachers(): void
    {
        $school = $this->newSchool();
        $school->update(['grade_lock_after_days' => 7]);
        $teacherUser = $this->memberOf($school, SchoolRole::TEACHER);
        $data = $this->seedAcademic($school, $teacherUser);
        $this->actingAs($teacherUser);

        $this->get(route('school.grades.index', [
            'academic_year_id' => $data['year']->id,
            'school_class_id' => $data['class']->id,
            'subject_id' => $data['subject']->id,
            'assessment_date' => now()->subDays(30)->toDateString(),
        ]))->assertInertia(fn ($page) => $page
            ->component('school/pages/SchoolGrades')
            ->where('grade_lock.days', 7)
            ->where('grade_lock.locked', true));
    }

    public function test_admin_sets_the_lock_policy_from_the_school_profile(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));

        $this->put(route('school.profile.update'), [
            'name' => $school->name, 'grade_lock_after_days' => 14,
        ])->assertSessionHasNoErrors();

        $this->assertSame(14, $school->fresh()->grade_lock_after_days);
    }
}
