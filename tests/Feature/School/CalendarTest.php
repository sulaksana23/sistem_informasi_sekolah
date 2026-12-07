<?php

namespace Tests\Feature\School;

use App\Enums\SchoolRole;
use App\Models\AcademicEvent;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Libur Semester',
            'type' => 'holiday',
            'starts_on' => '2026-12-20',
            'ends_on' => '2026-12-31',
            'description' => 'Libur akhir semester ganjil',
            ...$overrides,
        ];
    }

    public function test_admin_creates_updates_and_deletes_an_event(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.academic-calendar.store'), $this->payload())
            ->assertRedirect(route('school.academic-calendar.index'))
            ->assertSessionHasNoErrors();

        $event = $this->inSchool($school, fn () => AcademicEvent::query()->firstOrFail());
        $this->assertSame('holiday', $event->type->value);

        $this->put(route('school.academic-calendar.update', ['id' => $event->id]), $this->payload(['title' => 'Libur Akhir Tahun']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_events', ['id' => $event->id, 'title' => 'Libur Akhir Tahun']);

        $this->get(route('school.academic-calendar.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('school/pages/SchoolCalendar')
            ->has('events', 1)
            ->has('types', 5));

        $this->delete(route('school.academic-calendar.destroy', ['id' => $event->id]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('academic_events', 0);
    }

    public function test_event_can_be_linked_to_an_academic_year_of_the_same_school(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.academic-calendar.store'), $this->payload(['academic_year_id' => $data['year']->id]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_events', ['academic_year_id' => $data['year']->id]);

        $this->get(route('school.academic-calendar.index', ['academic_year_id' => $data['year']->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('events', 1)->where('selected_year', $data['year']->id));
    }

    public function test_academic_year_from_another_school_is_rejected(): void
    {
        $school = $this->newSchool();
        $other = $this->newSchool();
        $foreignYear = $this->seedAcademic($other)['year'];
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.academic-calendar.store'), $this->payload(['academic_year_id' => $foreignYear->id]))
            ->assertSessionHasErrors('academic_year_id');
    }

    public function test_end_date_must_not_precede_start_date(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.academic-calendar.store'), $this->payload(['ends_on' => '2026-12-01']))
            ->assertSessionHasErrors('ends_on');
    }

    public function test_teacher_cannot_manage_calendar_and_cannot_see_other_school_events(): void
    {
        $school = $this->newSchool();
        $other = $this->newSchool();
        $this->inSchool($other, fn () => AcademicEvent::create([
            'title' => 'Milik Sekolah Lain', 'type' => 'activity', 'starts_on' => '2026-12-01',
        ]));

        $this->actingAs($this->memberOf($school, SchoolRole::TEACHER))
            ->get(route('school.academic-calendar.index'))->assertForbidden();

        $this->actingAs($this->memberOf($school))
            ->get(route('school.academic-calendar.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('events', 0));
    }
}
