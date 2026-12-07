<?php

namespace App\Http\Controllers\Grade;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\StoreGradesRequest;
use App\Services\Grade\GradeService;
use App\Support\SchoolClock;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'assessment_name' => ['nullable', 'string', 'max:120'],
            'assessment_date' => ['nullable', 'date', 'before_or_equal:'.SchoolClock::today()],
            'max_score' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
        ]);

        return Inertia::render('school/pages/SchoolGrades', GradeService::gradePage($request->user(), $filters));
    }

    public function store(StoreGradesRequest $request)
    {
        GradeService::saveGrades($request->user(), $request->validated());

        return to_route('school.grades.index', $request->only('school_class_id', 'academic_year_id', 'subject_id', 'assessment_name', 'assessment_date', 'max_score'))
            ->with('success', 'Nilai berhasil disimpan.');
    }
}
