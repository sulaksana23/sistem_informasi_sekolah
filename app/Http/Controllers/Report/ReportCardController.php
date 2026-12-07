<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Services\ReportCard\ReportCardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportCardController extends Controller
{
    public function show(Request $request, int $id): Response
    {
        $filters = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return Inertia::render('school/pages/SchoolReportCard', ReportCardService::page(
            $id,
            isset($filters['academic_year_id']) ? (int) $filters['academic_year_id'] : null,
        ));
    }
}
