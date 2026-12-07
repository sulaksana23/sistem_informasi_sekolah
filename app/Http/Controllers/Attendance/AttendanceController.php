<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\StoreAttendanceRequest;
use App\Services\Attendance\AttendanceService;
use App\Support\SchoolClock;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'attendance_date' => ['nullable', 'date', 'before_or_equal:'.SchoolClock::today()],
        ]);

        return Inertia::render('school/pages/SchoolAttendance', AttendanceService::attendancePage($request->user(), $filters));
    }

    public function recap(Request $request)
    {
        $filters = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        return Inertia::render('school/pages/SchoolAttendanceRecap', AttendanceService::recapPage($request->user(), $filters));
    }

    public function store(StoreAttendanceRequest $request)
    {
        AttendanceService::saveAttendance($request->user(), $request->validated());

        return to_route('school.attendance.index', $request->only('school_class_id', 'academic_year_id', 'attendance_date'))
            ->with('success', 'Absensi berhasil disimpan.');
    }
}
