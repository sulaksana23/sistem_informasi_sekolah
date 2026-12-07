<?php

namespace App\Http\Controllers\Schedule;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\StoreLessonScheduleRequest;
use App\Services\Schedule\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LessonScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'min:1'],
            'school_class_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return Inertia::render('school/pages/SchoolSchedules', ScheduleService::page($filters));
    }

    public function store(StoreLessonScheduleRequest $request): RedirectResponse
    {
        ScheduleService::saveSchedule(null, $request->validated());

        return to_route('school.schedules.index')->with('success', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    public function update(StoreLessonScheduleRequest $request, int $id): RedirectResponse
    {
        ScheduleService::saveSchedule($id, $request->validated());

        return to_route('school.schedules.index')->with('success', 'Jadwal pelajaran berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        ScheduleService::destroySchedule($id);

        return to_route('school.schedules.index')->with('success', 'Jadwal pelajaran berhasil dihapus.');
    }
}
