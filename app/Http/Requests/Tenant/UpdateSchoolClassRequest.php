<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminTenant() ?? false;
    }

    public function rules(): array
    {
        $tenantId = $this->user()->tenant_id;
        $schoolClass = $this->route('class');

        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('school_classes', 'name')
                    ->where('tenant_id', $tenantId)
                    ->where('academic_year', $this->input('academic_year', '2026/2027'))
                    ->ignore($schoolClass?->id),
            ],
            'academic_year' => ['required', 'string', 'max:20'],
            'grade_level' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Kelas dengan nama dan tahun ajaran ini sudah ada.',
        ];
    }
}
