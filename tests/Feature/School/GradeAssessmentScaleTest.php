<?php

namespace Tests\Feature\School;

use App\Models\AuditLog;
use App\Models\Grade;
use Tests\TestCase;

/**
 * max_score adalah milik asesmen (kelas + mapel + nama asesmen), bukan milik
 * baris siswa: menyimpan ulang dengan skala baru harus menyamakan seluruh
 * baris asesmen itu, termasuk baris yang tidak dikirim dengan skor.
 */
class GradeAssessmentScaleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function payload(array $academic, int $maxScore, array $scores): array
    {
        return [
            'school_class_id' => $academic['class']->id,
            'academic_year_id' => $academic['year']->id,
            'subject_id' => $academic['subject']->id,
            'assessment_name' => 'P1',
            'assessment_date' => '2026-08-01',
            'max_score' => $maxScore,
            'students' => collect($academic['enrollments'])->values()->map(fn ($enrollment, $i) => [
                'enrollment_id' => $enrollment->id, 'score' => $scores[$i] ?? '', 'note' => '',
            ])->all(),
        ];
    }

    public function test_changing_max_score_updates_rows_not_resubmitted(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));
        $academic = $this->seedAcademic($school);

        $this->post(route('school.grades.store'), $this->payload($academic, 100, [80, 70]))->assertSessionHasNoErrors();
        $this->post(route('school.grades.store'), $this->payload($academic, 50, [40, '']))->assertSessionHasNoErrors();

        $rows = Grade::query()->orderBy('student_enrollment_id')->get();
        $this->assertCount(2, $rows);
        $this->assertSame('50.00', $rows[0]->max_score);
        // Baris yang dikirim tanpa skor tetap ikut skala asesmen baru.
        $this->assertSame('50.00', $rows[1]->max_score);
        $this->assertSame('70.00', $rows[1]->score);
    }

    public function test_scale_change_is_audited(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));
        $academic = $this->seedAcademic($school);

        $this->post(route('school.grades.store'), $this->payload($academic, 100, [80, 70]))->assertSessionHasNoErrors();
        $this->post(route('school.grades.store'), $this->payload($academic, 50, ['', '']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'grade', 'event' => 'updated']);
        $log = AuditLog::query()->where('auditable_type', 'grade')->latest('id')->first();
        $this->assertSame(100.0, (float) $log->old_values['max_score']);
        $this->assertSame(50.0, (float) $log->new_values['max_score']);
    }

    public function test_score_above_new_scale_is_flagged_for_review(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));
        $academic = $this->seedAcademic($school);

        // Skor pertama (90) melebihi skala baru, skor kedua (40) tidak.
        $this->post(route('school.grades.store'), $this->payload($academic, 100, [90, 40]))->assertSessionHasNoErrors();
        $this->post(route('school.grades.store'), $this->payload($academic, 50, ['', '']))->assertSessionHasNoErrors();

        $rows = Grade::query()->orderBy('student_enrollment_id')->get();
        $this->assertStringContainsString('perlu ditinjau', (string) $rows[0]->note);
        $this->assertNull($rows[1]->note);
    }

    public function test_saving_same_scale_does_not_create_extra_audit_rows(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));
        $academic = $this->seedAcademic($school);

        $this->post(route('school.grades.store'), $this->payload($academic, 100, [80, 70]))->assertSessionHasNoErrors();
        $before = AuditLog::query()->count();
        $this->post(route('school.grades.store'), $this->payload($academic, 100, [80, 70]))->assertSessionHasNoErrors();

        $this->assertSame($before, AuditLog::query()->count());
    }
}
