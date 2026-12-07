<?php

namespace Tests\Feature\School;

use App\Enums\SchoolRole;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Student;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ReportCardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function seedRecords(array $data): void
    {
        $enrollment = $data['enrollments'][0];
        Attendance::create([
            'student_enrollment_id' => $enrollment->id, 'attendance_date' => '2026-08-03',
            'status' => 'present', 'recorded_by' => null,
        ]);
        Attendance::create([
            'student_enrollment_id' => $enrollment->id, 'attendance_date' => '2026-08-04',
            'status' => 'absent', 'recorded_by' => null,
        ]);
        Grade::create([
            'student_enrollment_id' => $enrollment->id, 'subject_id' => $data['subject']->id,
            'assessment_name' => 'UH 1', 'assessment_date' => '2026-08-10',
            'score' => 90, 'max_score' => 100, 'recorded_by' => null,
        ]);
        Grade::create([
            'student_enrollment_id' => $enrollment->id, 'subject_id' => $data['subject']->id,
            'assessment_name' => 'UH 2', 'assessment_date' => '2026-09-10',
            'score' => 6, 'max_score' => 10, 'recorded_by' => null,
        ]);
    }

    public function test_admin_opens_a_report_card_with_grades_and_attendance(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->inSchool($school, fn () => $this->seedRecords($data));
        $student = $data['students'][0];
        $this->actingAs($this->memberOf($school));

        $this->get(route('school.report-card.show', ['id' => $student->id, 'academic_year_id' => $data['year']->id]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('school/pages/SchoolReportCard')
                ->where('student.name', $student->name)
                ->where('class_name', $data['class']->name)
                ->where('enrolled', true)
                ->has('subjects', 1)
                ->where('subjects.0.subject', 'Matematika')
                ->has('subjects.0.assessments', 2)
                ->where('subjects.0.average', 75)
                ->where('attendance.present', 1)
                ->where('attendance.absent', 1)
                ->where('attendance.total', 2));
    }

    public function test_report_card_shows_class_rank(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->inSchool($school, function () use ($data) {
            // Siswa pertama dapat 90, siswa kedua 60 → peringkat 1 dan 2.
            foreach ([[$data['enrollments'][0], 90], [$data['enrollments'][1], 60]] as [$enrollment, $score]) {
                Grade::create([
                    'student_enrollment_id' => $enrollment->id, 'subject_id' => $data['subject']->id,
                    'assessment_name' => 'UH 1', 'assessment_date' => '2026-08-10',
                    'score' => $score, 'max_score' => 100, 'recorded_by' => null,
                ]);
            }
        });
        $this->actingAs($this->memberOf($school));

        $this->get(route('school.report-card.show', ['id' => $data['students'][0]->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('summary.rank', 1)
                ->where('summary.class_size', 2)
                ->where('summary.average', 90));

        $this->get(route('school.report-card.show', ['id' => $data['students'][1]->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('summary.rank', 2)
                ->where('summary.average', 60));
    }

    public function test_report_card_without_enrollment_reports_it_gracefully(): void
    {
        $school = $this->newSchool();
        $student = $this->inSchool($school, fn () => Student::create([
            'student_number' => 'S-50', 'name' => 'Belum Ditempatkan', 'gender' => 'female', 'status' => 'active',
        ]));
        $this->actingAs($this->memberOf($school));

        $this->get(route('school.report-card.show', ['id' => $student->id]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('enrolled', false)
                ->has('subjects', 0));
    }

    public function test_teacher_cannot_open_report_cards(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school, SchoolRole::TEACHER));

        $this->get(route('school.report-card.show', ['id' => $data['students'][0]->id]))->assertForbidden();
    }

    public function test_student_from_another_school_is_not_reachable(): void
    {
        $school = $this->newSchool();
        $other = $this->newSchool();
        $foreign = $this->seedAcademic($other)['students'][0];
        $this->actingAs($this->memberOf($school));

        $this->get(route('school.report-card.show', ['id' => $foreign->id]))->assertNotFound();
    }

    public function test_year_filter_must_belong_to_the_student(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $otherYear = $this->inSchool($school, fn () => AcademicYear::create([
            'name' => '2027/2028', 'starts_at' => '2027-07-01', 'ends_at' => '2028-06-30', 'is_active' => false,
        ]));
        $this->actingAs($this->memberOf($school));

        $this->get(route('school.report-card.show', [
            'id' => $data['students'][0]->id, 'academic_year_id' => $otherYear->id,
        ]))->assertNotFound();
    }
}
