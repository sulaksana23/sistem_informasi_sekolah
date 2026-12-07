<?php

namespace App\Repositories\Calendar;

use App\Models\AcademicEvent;
use App\Models\AcademicYear;
use Itmm\EasyRepository\Implementations\Eloquent;

class CalendarRepositoryImplement extends Eloquent implements CalendarRepository
{
    public function __construct(protected AcademicEvent $model) {}

    public function yearOptions(): array
    {
        return AcademicYear::query()->orderByDesc('starts_at')->get()
            ->map(fn (AcademicYear $row) => ['value' => $row->id, 'label' => $row->name])->all();
    }

    public function events(?int $yearId): array
    {
        return AcademicEvent::query()
            ->with('academicYear:id,name')
            ->when($yearId, fn ($query) => $query->where('academic_year_id', $yearId))
            ->orderBy('starts_on')->orderBy('id')
            ->get()
            ->map(fn (AcademicEvent $row) => [
                'id' => $row->id,
                'academic_year_id' => $row->academic_year_id,
                'year_name' => $row->academicYear?->name,
                'title' => $row->title,
                'type' => $row->type->value,
                'type_label' => $row->type->label(),
                'starts_on' => $row->starts_on?->format('Y-m-d'),
                'ends_on' => $row->ends_on?->format('Y-m-d'),
                'description' => $row->description,
            ])->all();
    }

    public function findEvent(int $id): ?AcademicEvent
    {
        return AcademicEvent::query()->find($id);
    }

    public function academicYearExists(int $yearId): bool
    {
        return AcademicYear::query()->whereKey($yearId)->exists();
    }

    public function saveEvent(?int $id, array $data): AcademicEvent
    {
        $event = $id !== null ? AcademicEvent::query()->findOrFail($id) : new AcademicEvent;
        $event->fill($data)->save();

        return $event;
    }

    public function deleteEvent(AcademicEvent $event): void
    {
        $event->delete();
    }
}
