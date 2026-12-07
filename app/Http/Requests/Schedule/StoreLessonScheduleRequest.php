<?php

namespace App\Http\Requests\Schedule;

use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLessonScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && TenantContext::active()->schoolId() !== null;
    }

    public function rules(): array
    {
        $schoolId = TenantContext::active()->schoolId();

        return [
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'school_class_id' => ['required', 'integer', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->where('school_id', $schoolId)->whereNull('deleted_at')],
            'day_of_week' => ['required', 'integer', 'between:1,6'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'room' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'ends_at.after' => 'Jam selesai harus setelah jam mulai.',
            'day_of_week.between' => 'Hari harus antara Senin dan Sabtu.',
            'starts_at.date_format' => 'Format jam mulai harus HH:MM.',
            'ends_at.date_format' => 'Format jam selesai harus HH:MM.',
        ];
    }
}
