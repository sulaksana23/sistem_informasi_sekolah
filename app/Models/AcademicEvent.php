<?php

namespace App\Models;

use App\Enums\AcademicEventType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['academic_year_id', 'title', 'type', 'starts_on', 'ends_on', 'description'])]
class AcademicEvent extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'type' => AcademicEventType::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
