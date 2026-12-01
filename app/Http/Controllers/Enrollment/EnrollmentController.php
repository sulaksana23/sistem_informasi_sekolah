<?php

namespace App\Http\Controllers\Enrollment;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\StoreEnrollmentRequest;
use App\Services\Enrollment\EnrollmentService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id']]);

        return Inertia::render('school/pages/SchoolRelation', EnrollmentService::relationPage(isset($filters['academic_year_id']) ? (int) $filters['academic_year_id'] : null));
    }

    public function store(StoreEnrollmentRequest $request)
    {
        EnrollmentService::saveEnrollment($request->validated());

        return to_route('school.enrollments.index')->with('success', 'Penempatan siswa berhasil disimpan.');
    }

    public function destroy(int $id)
    {
        EnrollmentService::deleteEnrollment($id);

        return to_route('school.enrollments.index')->with('success', 'Penempatan siswa berhasil dihapus.');
    }
}
