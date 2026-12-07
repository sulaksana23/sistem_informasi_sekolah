<?php

namespace App\Http\Requests\Schedule;

use App\Enums\AcademicEventType;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcademicEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && TenantContext::active()->schoolId() !== null;
    }

    public function rules(): array
    {
        $schoolId = TenantContext::active()->schoolId();

        return [
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(AcademicEventType::class)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul agenda wajib diisi.',
            'starts_on.required' => 'Tanggal mulai wajib diisi.',
            'ends_on.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
