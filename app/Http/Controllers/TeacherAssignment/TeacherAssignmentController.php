<?php

namespace App\Http\Controllers\TeacherAssignment;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\StoreTeacherAssignmentRequest;
use App\Services\TeacherAssignment\TeacherAssignmentService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TeacherAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id']]);

        return Inertia::render('school/pages/SchoolRelation', TeacherAssignmentService::relationPage(isset($filters['academic_year_id']) ? (int) $filters['academic_year_id'] : null));
    }

    public function store(StoreTeacherAssignmentRequest $request)
    {
        TeacherAssignmentService::saveTeacherAssignment($request->validated());

        return to_route('school.teacher-assignments.index')->with('success', 'Penugasan guru berhasil disimpan.');
    }

    public function destroy(int $id)
    {
        TeacherAssignmentService::deleteTeacherAssignment($id);

        return to_route('school.teacher-assignments.index')->with('success', 'Penugasan guru berhasil dihapus.');
    }
}
