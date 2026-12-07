<?php

namespace Tests\Feature\School;

use App\Models\StudentEnrollment;
use App\Support\SchoolClock;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Tanggal operasional (absensi, asesmen, "hari ini" dasbor) mengikuti zona
 * waktu sekolah, bukan UTC. Regresi yang dijaga: pada 00:00-07:00 WIB
 * tanggal hari ini dulu ditolak karena UTC masih tanggal kemarin.
 */
class BusinessDateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_school_clock_today_uses_business_timezone(): void
    {
        // 2026-12-04 23:30 UTC == 2026-12-05 06:30 WIB
        Carbon::setTestNow(Carbon::parse('2026-12-04 23:30:00', 'UTC'));

        $this->assertSame('2026-12-05', SchoolClock::today());
        $this->assertSame('2026-12-04', now()->toDateString());
    }

    public function test_attendance_for_local_today_is_accepted_before_utc_midnight(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 23:30:00', 'UTC'));

        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));
        $academic = $this->seedAcademic($school);

        $this->post(route('school.attendance.store'), [
            'school_class_id' => $academic['class']->id,
            'academic_year_id' => $academic['year']->id,
            'attendance_date' => '2026-12-05',
            'students' => collect($academic['enrollments'])->map(fn (StudentEnrollment $e) => [
                'enrollment_id' => $e->id, 'status' => 'present', 'note' => '',
            ])->all(),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', ['attendance_date' => '2026-12-05 00:00:00', 'status' => 'present']);
    }

    public function test_future_local_date_is_still_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 23:30:00', 'UTC'));

        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));
        $academic = $this->seedAcademic($school);

        $this->post(route('school.attendance.store'), [
            'school_class_id' => $academic['class']->id,
            'academic_year_id' => $academic['year']->id,
            'attendance_date' => '2026-12-06',
            'students' => collect($academic['enrollments'])->map(fn (StudentEnrollment $e) => [
                'enrollment_id' => $e->id, 'status' => 'present', 'note' => '',
            ])->all(),
        ])->assertSessionHasErrors('attendance_date');
    }

    public function test_attendance_page_defaults_to_local_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 23:30:00', 'UTC'));

        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));
        $this->seedAcademic($school);

        $this->get(route('school.attendance.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('selected_date', '2026-12-05'));
    }
}
