<?php

namespace App\Http\Requests\Invitation;

use App\Enums\SchoolRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:150'],
            'role' => ['required', Rule::enum(SchoolRole::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email calon anggota wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'role.required' => 'Pilih peran untuk anggota baru.',
        ];
    }
}
