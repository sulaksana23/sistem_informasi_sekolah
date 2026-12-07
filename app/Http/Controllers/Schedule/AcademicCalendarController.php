<?php

namespace App\Http\Controllers\Schedule;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\StoreAcademicEventRequest;
use App\Services\Calendar\CalendarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AcademicCalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return Inertia::render('school/pages/SchoolCalendar', CalendarService::page($filters));
    }

    public function store(StoreAcademicEventRequest $request): RedirectResponse
    {
        CalendarService::saveEvent(null, $request->validated());

        return to_route('school.academic-calendar.index')->with('success', 'Agenda berhasil ditambahkan.');
    }

    public function update(StoreAcademicEventRequest $request, int $id): RedirectResponse
    {
        CalendarService::saveEvent($id, $request->validated());

        return to_route('school.academic-calendar.index')->with('success', 'Agenda berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        CalendarService::destroyEvent($id);

        return to_route('school.academic-calendar.index')->with('success', 'Agenda berhasil dihapus.');
    }
}
