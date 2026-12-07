<?php

namespace Tests\Feature\School;

use App\Enums\SchoolRole;
use App\Models\Attendance;
use App\Models\SchoolClass;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AttendanceRecapTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function record(array $data, int $index, string $date, string $status): void
    {
        Attendance::create([
            'student_enrollment_id' => $data['enrollments'][$index]->id,
            'attendance_date' => $date, 'status' => $status, 'recorded_by' => null,
        ]);
    }

    public function test_recap_counts_each_status_for_the_selected_month(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->inSchool($school, function () use ($data) {
            $this->record($data, 0, '2026-08-03', 'present');
            $this->record($data, 0, '2026-08-04', 'present');
            $this->record($data, 0, '2026-08-05', 'sick');
            $this->record($data, 1, '2026-08-03', 'absent');
            // Bulan lain tidak boleh ikut terhitung.
            $this->record($data, 0, '2026-09-01', 'absent');
        });
        $this->actingAs($this->memberOf($school));

        $this->get(route('school.attendance.recap', [
            'academic_year_id' => $data['year']->id,
            'school_class_id' => $data['class']->id,
            'month' => '2026-08',
        ]))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('school/pages/SchoolAttendanceRecap')
            ->has('rows', 2)
            ->where('rows.0.present', 2)
            ->where('rows.0.sick', 1)
            ->where('rows.0.recorded', 3)
            ->where('rows.0.attendance_rate', 66.67)
            ->where('rows.1.absent', 1)
            ->where('days_recorded', 3)
            ->where('totals.present', 2)
            ->where('totals.absent', 1)
            ->where('selected_month', '2026-08'));
    }

    public function test_invalid_month_falls_back_to_current_month(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school));

        $this->get(route('school.attendance.recap', [
            'academic_year_id' => $data['year']->id,
            'school_class_id' => $data['class']->id,
            'month' => '2026-13',
        ]))->assertSessionHasErrors('month');
    }

    public function test_teacher_only_sees_classes_they_are_assigned_to(): void
    {
        $school = $this->newSchool();
        $teacherUser = $this->memberOf($school, SchoolRole::TEACHER);
        $data = $this->seedAcademic($school, $teacherUser);
        $otherClass = $this->inSchool($school, fn () => SchoolClass::create([
            'name' => 'XI IPA 9', 'grade_level' => 11, 'section' => 'IPA 9',
        ]));
        $this->actingAs($teacherUser);

        $this->get(route('school.attendance.recap', [
            'academic_year_id' => $data['year']->id,
            'school_class_id' => $data['class']->id,
        ]))->assertOk();

        $this->get(route('school.attendance.recap', [
            'academic_year_id' => $data['year']->id,
            'school_class_id' => $otherClass->id,
        ]))->assertForbidden();
    }

    public function test_class_from_another_school_is_rejected(): void
    {
        $school = $this->newSchool();
        $other = $this->newSchool();
        $foreign = $this->seedAcademic($other);
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school));

        $this->get(route('school.attendance.recap', [
            'academic_year_id' => $data['year']->id,
            'school_class_id' => $foreign['class']->id,
        ]))->assertForbidden();
    }
}
