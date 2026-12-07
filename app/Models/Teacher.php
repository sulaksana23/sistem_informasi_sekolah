<?php

namespace App\Models;

use App\Enums\TeacherStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ReleasesUniqueValuesOnSoftDelete;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'employee_number', 'name', 'email', 'phone', 'address', 'status'])]
class Teacher extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use ReleasesUniqueValuesOnSoftDelete;
    use SoftDeletes;

    protected function casts(): array
    {
        return ['status' => TeacherStatus::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function homeroomClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'homeroom_teacher_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class);
    }
}
