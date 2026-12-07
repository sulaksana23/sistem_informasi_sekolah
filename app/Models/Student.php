<?php

namespace App\Models;

use App\Enums\StudentGender;
use App\Enums\StudentStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ReleasesUniqueValuesOnSoftDelete;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'student_number', 'nisn', 'name', 'gender', 'birth_date', 'phone', 'address', 'status'])]
class Student extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use ReleasesUniqueValuesOnSoftDelete;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'gender' => StudentGender::class,
            'status' => StudentStatus::class,
            'birth_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }
}
