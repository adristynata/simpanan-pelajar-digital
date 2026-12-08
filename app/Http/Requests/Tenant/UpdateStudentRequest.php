<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminTenant() ?? false;
    }

    public function rules(): array
    {
        return [
            'class_name' => ['required', 'string', 'max:80'],
            'academic_year' => ['required', 'string', 'max:20'],
            'full_name' => ['required', 'string', 'max:150'],
            'nisn' => ['nullable', 'digits:10'],
            'phone' => ['nullable', 'string', 'max:20'],
            'parent_name' => ['nullable', 'string', 'max:150'],
            'parent_phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nisn.digits' => 'NISN harus 10 digit angka.',
        ];
    }
}