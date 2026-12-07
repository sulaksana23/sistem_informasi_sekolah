<?php

namespace Tests\Feature\School;

use App\Enums\SchoolRole;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Database\QueryException;
use Tests\TestCase;

/**
 * NIS/NISN/NIP dilepas saat baris di-soft delete (unique_owner) sehingga
 * nomor itu bisa dipakai record baru, sementara dua record hidup dengan
 * nomor sama tetap ditolak.
 */
class UniqueNumberReuseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_student_number_can_be_reused_after_soft_delete(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));

        $payload = ['student_number' => 'S-77', 'nisn' => '0077', 'name' => 'Siswa Lama', 'gender' => 'male', 'status' => 'active'];
        $this->post(route('school.catalog.store', ['section' => 'students']), $payload)->assertSessionHasNoErrors();

        $id = $this->inSchool($school, fn () => (int) Student::query()->where('student_number', 'S-77')->value('id'));
        $this->delete(route('school.catalog.destroy', ['section' => 'students', 'id' => $id]))->assertSessionHasNoErrors();
        $this->assertSoftDeleted('students', ['id' => $id]);

        $this->post(route('school.catalog.store', ['section' => 'students']), [...$payload, 'name' => 'Siswa Baru'])
            ->assertSessionHasNoErrors();

        $this->inSchool($school, function () {
            $this->assertSame(1, Student::query()->where('student_number', 'S-77')->count());
            $this->assertSame(2, Student::withTrashed()->where('student_number', 'S-77')->count());
        });
    }

    public function test_two_live_students_cannot_share_a_number(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));

        $payload = ['student_number' => 'S-88', 'name' => 'Satu', 'gender' => 'male', 'status' => 'active'];
        $this->post(route('school.catalog.store', ['section' => 'students']), $payload)->assertSessionHasNoErrors();
        $this->post(route('school.catalog.store', ['section' => 'students']), [...$payload, 'name' => 'Dua'])
            ->assertSessionHasErrors('student_number');
    }

    public function test_teacher_employee_number_can_be_reused_after_soft_delete(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));

        $payload = ['employee_number' => 'G-77', 'name' => 'Guru Lama', 'status' => 'active'];
        $this->post(route('school.catalog.store', ['section' => 'teachers']), $payload)->assertSessionHasNoErrors();
        $id = $this->inSchool($school, fn () => (int) Teacher::query()->where('employee_number', 'G-77')->value('id'));
        $this->delete(route('school.catalog.destroy', ['section' => 'teachers', 'id' => $id]))->assertSessionHasNoErrors();

        $this->post(route('school.catalog.store', ['section' => 'teachers']), [...$payload, 'name' => 'Guru Baru'])
            ->assertSessionHasNoErrors();

        $this->inSchool($school, fn () => $this->assertSame(1, Teacher::query()->where('employee_number', 'G-77')->count()));
    }

    public function test_same_user_can_be_linked_as_teacher_again_after_soft_delete(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));
        $teacherUser = $this->memberOf($school, SchoolRole::TEACHER);

        $this->post(route('school.catalog.store', ['section' => 'teachers']), [
            'user_id' => $teacherUser->id, 'employee_number' => 'G-88', 'name' => 'Guru Akun', 'status' => 'active',
        ])->assertSessionHasNoErrors();

        $id = $this->inSchool($school, fn () => (int) Teacher::query()->where('employee_number', 'G-88')->value('id'));
        $this->delete(route('school.catalog.destroy', ['section' => 'teachers', 'id' => $id]))->assertSessionHasNoErrors();

        // Akun yang sama boleh ditautkan lagi ke record guru baru.
        $this->post(route('school.catalog.store', ['section' => 'teachers']), [
            'user_id' => $teacherUser->id, 'employee_number' => 'G-89', 'name' => 'Guru Akun (baru)', 'status' => 'active',
        ])->assertSessionHasNoErrors();

        $this->inSchool($school, function () use ($teacherUser) {
            $this->assertSame(1, Teacher::query()->where('user_id', $teacherUser->id)->count());
            $this->assertSame(2, Teacher::withTrashed()->where('user_id', $teacherUser->id)->count());
        });
    }

    public function test_two_live_teachers_cannot_share_a_user_account(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));
        $teacherUser = $this->memberOf($school, SchoolRole::TEACHER);

        $this->post(route('school.catalog.store', ['section' => 'teachers']), [
            'user_id' => $teacherUser->id, 'employee_number' => 'G-90', 'name' => 'Guru Satu', 'status' => 'active',
        ])->assertSessionHasNoErrors();

        $this->post(route('school.catalog.store', ['section' => 'teachers']), [
            'user_id' => $teacherUser->id, 'employee_number' => 'G-91', 'name' => 'Guru Dua', 'status' => 'active',
        ])->assertSessionHasErrors('user_id');
    }

    public function test_restoring_a_student_takes_the_number_back_and_conflicts_on_live_row(): void
    {
        $school = $this->newSchool();

        [$oldId, $newId] = $this->inSchool($school, function () {
            $old = Student::create(['student_number' => 'S-70', 'name' => 'Lama', 'gender' => 'male', 'status' => 'active']);
            $old->delete();
            $new = Student::create(['student_number' => 'S-70', 'name' => 'Baru', 'gender' => 'female', 'status' => 'active']);

            return [$old->id, $new->id];
        });

        // Nomor sedang dipakai baris hidup, jadi restore harus ditolak database
        // (bukan diam-diam membuat dua siswa bernomor sama).
        $this->inSchool($school, function () use ($oldId) {
            $this->expectException(QueryException::class);
            Student::withTrashed()->findOrFail($oldId)->restore();
        });
    }

    public function test_restoring_a_student_without_conflict_resets_the_marker(): void
    {
        $school = $this->newSchool();

        $oldId = $this->inSchool($school, function () {
            $student = Student::create(['student_number' => 'S-71', 'name' => 'Lama', 'gender' => 'male', 'status' => 'active']);
            $student->delete();

            return $student->id;
        });

        $this->inSchool($school, function () use ($oldId) {
            Student::withTrashed()->findOrFail($oldId)->restore();
            $restored = Student::query()->findOrFail($oldId);
            $this->assertSame(0, (int) $restored->unique_owner);
            $this->assertNull($restored->deleted_at);
        });
    }

    public function test_database_rejects_duplicate_live_number_even_without_validation(): void
    {
        $school = $this->newSchool();

        $this->inSchool($school, function () {
            Student::create(['student_number' => 'S-99', 'name' => 'A', 'gender' => 'male', 'status' => 'active']);

            $this->expectException(QueryException::class);
            Student::create(['student_number' => 'S-99', 'name' => 'B', 'gender' => 'female', 'status' => 'active']);
        });
    }
}
