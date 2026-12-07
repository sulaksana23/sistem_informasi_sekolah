<?php

namespace App\Http\Requests\School;

use Illuminate\Foundation\Http\FormRequest;

class ImportStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv,txt', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas CSV yang akan diimpor.',
            'file.mimes' => 'Berkas harus berformat CSV.',
            'file.extensions' => 'Berkas harus berekstensi .csv atau .txt.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
        ];
    }
}
