<?php

namespace Tests\Feature\School;

use App\Enums\SchoolRole;
use App\Models\LessonSchedule;
use App\Models\SchoolClass;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function payload(array $data, array $overrides = []): array
    {
        return [
            'academic_year_id' => $data['year']->id,
            'school_class_id' => $data['class']->id,
            'subject_id' => $data['subject']->id,
            'teacher_id' => $data['teacher']->id,
            'day_of_week' => 1,
            'starts_at' => '07:00',
            'ends_at' => '08:30',
            'room' => 'R-1',
            ...$overrides,
        ];
    }

    public function test_admin_creates_and_lists_a_lesson_schedule(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.schedules.store'), $this->payload($data))
            ->assertRedirect(route('school.schedules.index'))
            ->assertSessionHasNoErrors();

        $this->get(route('school.schedules.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('school/pages/SchoolSchedules')
            ->has('schedules', 1)
            ->where('schedules.0.day_label', 'Senin')
            ->where('schedules.0.starts_at', '07:00')
            ->has('days', 6));
    }

    public function test_class_cannot_have_two_overlapping_lessons(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.schedules.store'), $this->payload($data))->assertSessionHasNoErrors();
        $this->post(route('school.schedules.store'), $this->payload($data, ['starts_at' => '08:00', 'ends_at' => '09:30', 'teacher_id' => null]))
            ->assertSessionHasErrors('starts_at');

        $this->assertSame(1, $this->inSchool($school, fn () => LessonSchedule::query()->count()));
    }

    public function test_teacher_cannot_teach_two_classes_at_the_same_time(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $secondClass = $this->inSchool($school, fn () => SchoolClass::create([
            'name' => 'X IPA 2', 'grade_level' => 10, 'section' => 'IPA 2',
        ]));
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.schedules.store'), $this->payload($data))->assertSessionHasNoErrors();
        $this->post(route('school.schedules.store'), $this->payload($data, [
            'school_class_id' => $secondClass->id, 'starts_at' => '08:00', 'ends_at' => '09:00',
        ]))->assertSessionHasErrors('starts_at');
    }

    public function test_adjacent_lessons_are_allowed(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.schedules.store'), $this->payload($data))->assertSessionHasNoErrors();
        $this->post(route('school.schedules.store'), $this->payload($data, ['starts_at' => '08:30', 'ends_at' => '10:00']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $this->inSchool($school, fn () => LessonSchedule::query()->count()));
    }

    public function test_updating_a_schedule_ignores_itself_in_conflict_check(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school));
        $this->post(route('school.schedules.store'), $this->payload($data))->assertSessionHasNoErrors();
        $schedule = $this->inSchool($school, fn () => LessonSchedule::query()->firstOrFail());

        $this->put(route('school.schedules.update', ['id' => $schedule->id]), $this->payload($data, ['ends_at' => '09:00']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lesson_schedules', ['id' => $schedule->id, 'ends_at' => '09:00']);
    }

    public function test_references_from_another_school_are_rejected(): void
    {
        $school = $this->newSchool();
        $other = $this->newSchool();
        $data = $this->seedAcademic($school);
        $foreign = $this->seedAcademic($other);
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.schedules.store'), $this->payload($data, ['subject_id' => $foreign['subject']->id]))
            ->assertSessionHasErrors('subject_id');
        $this->post(route('school.schedules.store'), $this->payload($data, ['teacher_id' => $foreign['teacher']->id]))
            ->assertSessionHasErrors('teacher_id');
    }

    public function test_invalid_time_format_and_order_are_rejected(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school));

        $this->post(route('school.schedules.store'), $this->payload($data, ['starts_at' => '7 pagi']))
            ->assertSessionHasErrors('starts_at');
        $this->post(route('school.schedules.store'), $this->payload($data, ['starts_at' => '10:00', 'ends_at' => '09:00']))
            ->assertSessionHasErrors('ends_at');
    }

    public function test_teacher_cannot_manage_schedules(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school, SchoolRole::TEACHER));

        $this->post(route('school.schedules.store'), $this->payload($data))->assertForbidden();
    }

    public function test_admin_deletes_a_schedule(): void
    {
        $school = $this->newSchool();
        $data = $this->seedAcademic($school);
        $this->actingAs($this->memberOf($school));
        $this->post(route('school.schedules.store'), $this->payload($data))->assertSessionHasNoErrors();
        $schedule = $this->inSchool($school, fn () => LessonSchedule::query()->firstOrFail());

        $this->delete(route('school.schedules.destroy', ['id' => $schedule->id]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('lesson_schedules', 0);
    }
}
