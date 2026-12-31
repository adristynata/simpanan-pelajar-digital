<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('school_code')) {
            $code = strtoupper(trim((string) $this->input('school_code')));

            $this->merge([
                'school_code' => $code === '' ? null : $code,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
            'school_code' => ['nullable', 'string', 'max:32', 'alpha_dash'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'NIS wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }
}
