<?php

namespace App\Services\Calendar;

use App\Enums\AcademicEventType;
use App\Models\AcademicEvent;
use App\Repositories\Calendar\CalendarRepository;
use Illuminate\Validation\ValidationException;
use Itmm\EasyRepository\Service;

class CalendarServiceImplement extends Service
{
    public function __construct(protected CalendarRepository $mainRepository) {}

    public function page(array $filters): array
    {
        $years = $this->mainRepository->yearOptions();
        $yearId = isset($filters['academic_year_id']) ? (int) $filters['academic_year_id'] : null;
        if ($yearId !== null && ! collect($years)->contains(fn ($row) => (int) $row['value'] === $yearId)) {
            abort(404);
        }

        return [
            'years' => $years,
            'selected_year' => $yearId,
            'events' => $this->mainRepository->events($yearId),
            'types' => AcademicEventType::options(),
        ];
    }

    public function saveEvent(?int $id, array $data): AcademicEvent
    {
        $yearId = isset($data['academic_year_id']) && $data['academic_year_id'] !== null && $data['academic_year_id'] !== ''
            ? (int) $data['academic_year_id'] : null;

        if ($yearId !== null && ! $this->mainRepository->academicYearExists($yearId)) {
            throw ValidationException::withMessages(['academic_year_id' => 'Tahun ajaran bukan milik sekolah ini.']);
        }

        $data['academic_year_id'] = $yearId;
        $data['ends_on'] = ($data['ends_on'] ?? null) === '' || ($data['ends_on'] ?? null) === null ? null : $data['ends_on'];
        $data['description'] = ($data['description'] ?? null) === '' ? null : $data['description'];

        return $this->mainRepository->saveEvent($id, $data);
    }

    public function destroyEvent(int $id): void
    {
        $event = $this->mainRepository->findEvent($id);
        abort_if($event === null, 404);
        $this->mainRepository->deleteEvent($event);
    }
}
