<?php

namespace Tests\Feature\School;

use App\Enums\SchoolRole;
use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudentImportExportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('siswa.csv', $content);
    }

    public function test_admin_can_import_students_with_normalized_values(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));

        $content = "student_number,nisn,name,gender,birth_date,phone,address,status\n"
            ."S-100,001,Siswa Satu,L,2010-01-31,0812,\"Jl. A\",aktif\n"
            ."S-101,,Siswa Dua,perempuan,31/01/2010,,,active\n";

        $this->post(route('school.students.import'), ['file' => $this->csv($content)])
            ->assertRedirect(route('school.students.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', '2 siswa berhasil diimpor.');

        $this->assertDatabaseHas('students', [
            'school_id' => $school->id, 'student_number' => 'S-100', 'gender' => 'male',
            'birth_date' => '2010-01-31 00:00:00', 'status' => 'active',
        ]);
        $this->assertDatabaseHas('students', [
            'school_id' => $school->id, 'student_number' => 'S-101', 'gender' => 'female',
            'birth_date' => '2010-01-31 00:00:00',
        ]);
    }

    public function test_import_accepts_indonesian_headers_and_semicolon_delimiter(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));

        $content = "nis;nama;jenis kelamin;status\nS-200;Ali;L;aktif\n";

        $this->post(route('school.students.import'), ['file' => $this->csv($content)])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', ['student_number' => 'S-200', 'gender' => 'male', 'status' => 'active']);
    }

    public function test_import_is_all_or_nothing_when_a_row_is_invalid(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));

        $content = "student_number,name,gender,status\n"
            ."S-300,Siswa Valid,male,active\n"
            ."S-301,,male,active\n";

        $this->post(route('school.students.import'), ['file' => $this->csv($content)])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('students', ['student_number' => 'S-300']);
        $this->assertDatabaseMissing('students', ['student_number' => 'S-301']);
    }

    public function test_import_rejects_an_existing_student_number(): void
    {
        $school = $this->newSchool();
        $this->inSchool($school, fn () => Student::create([
            'student_number' => 'S-400', 'name' => 'Sudah Ada', 'gender' => 'male', 'status' => 'active',
        ]));
        $this->actingAs($this->memberOf($school));

        $content = "student_number,name,gender,status\nS-400,Siswa Baru,male,active\n";

        $this->post(route('school.students.import'), ['file' => $this->csv($content)])
            ->assertSessionHasErrors('file');

        $this->assertSame(1, $this->inSchool($school, fn () => Student::query()->where('student_number', 'S-400')->count()));
    }

    public function test_import_is_tenant_scoped(): void
    {
        $school = $this->newSchool();
        $other = $this->newSchool();
        $this->inSchool($other, fn () => Student::create([
            'student_number' => 'S-500', 'name' => 'Sekolah Lain', 'gender' => 'male', 'status' => 'active',
        ]));
        $this->actingAs($this->memberOf($school));

        $content = "student_number,name,gender,status\nS-500,Siswa Sekolah Ini,female,active\n";

        $this->post(route('school.students.import'), ['file' => $this->csv($content)])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', ['school_id' => $school->id, 'student_number' => 'S-500']);
        $this->assertDatabaseHas('students', ['school_id' => $other->id, 'student_number' => 'S-500']);
    }

    public function test_export_streams_csv_with_header_and_formula_safe_cells(): void
    {
        $school = $this->newSchool();
        $this->inSchool($school, fn () => Student::create([
            'student_number' => 'S-600', 'name' => '=SUM(A1:A2)', 'gender' => 'female', 'status' => 'graduated',
        ]));
        $this->actingAs($this->memberOf($school));

        $response = $this->get(route('school.students.export'))->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $body = $response->streamedContent();
        $this->assertStringContainsString('student_number,nisn,name,gender,birth_date,phone,address,status', $body);
        $this->assertStringContainsString('S-600', $body);
        $this->assertStringContainsString("'=SUM(A1:A2)", $body);
        $this->assertStringContainsString('graduated', $body);
    }

    public function test_template_contains_headers_and_example_row(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school));

        $body = $this->get(route('school.students.import-template'))->assertOk()->streamedContent();

        $this->assertStringContainsString('student_number,nisn,name,gender,birth_date,phone,address,status', $body);
        $this->assertStringContainsString('S-0001', $body);
    }

    public function test_teacher_cannot_import_or_export(): void
    {
        $school = $this->newSchool();
        $this->actingAs($this->memberOf($school, SchoolRole::TEACHER));

        $this->post(route('school.students.import'), ['file' => $this->csv("student_number,name,gender,status\nS-700,Guru,male,active\n")])
            ->assertForbidden();
        $this->get(route('school.students.export'))->assertForbidden();
        $this->get(route('school.students.import-template'))->assertForbidden();
    }
}
