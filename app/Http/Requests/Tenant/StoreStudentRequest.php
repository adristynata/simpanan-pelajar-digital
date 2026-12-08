<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminTenant() ?? false;
    }

    public function rules(): array
    {
        $tenantId = $this->user()->tenant_id;

        return [
            'class_name' => ['required', 'string', 'max:80'],
            'academic_year' => ['required', 'string', 'max:20'],
            'nis' => [
                'required',
                'string',
                'max:32',
                'regex:/^[A-Za-z0-9]+$/',
                Rule::unique('students', 'nis')->where('tenant_id', $tenantId),
            ],
            'full_name' => ['required', 'string', 'max:150'],
            'nisn' => ['nullable', 'digits:10'],
            'phone' => ['nullable', 'string', 'max:20'],
            'parent_name' => ['nullable', 'string', 'max:150'],
            'parent_phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'nis.unique' => 'NIS ini sudah terdaftar di sekolah ini.',
            'nis.regex' => 'NIS hanya boleh berisi huruf dan angka.',
            'nisn.digits' => 'NISN harus 10 digit angka.',
        ];
    }
}