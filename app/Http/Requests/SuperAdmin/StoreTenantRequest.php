<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\SchoolLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('school_code')) {
            $this->merge([
                'school_code' => strtoupper(trim((string) $this->input('school_code'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'school_code' => ['required', 'string', 'min:3', 'max:32', 'alpha_dash', Rule::unique('tenants', 'school_code')],
            'npsn' => ['nullable', 'string', 'max:16', Rule::unique('tenants', 'npsn')],
            'level' => ['required', Rule::in(SchoolLevel::values())],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
