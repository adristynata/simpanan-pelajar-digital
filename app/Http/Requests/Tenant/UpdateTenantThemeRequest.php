<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantThemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminTenant() ?? false;
    }

    public function rules(): array
    {
        return [
            'theme_id' => [
                'nullable',
                'integer',
                Rule::exists('themes', 'id')->where('is_active', true),
            ],
            'event_date' => [
                'nullable',
                'date',
                'required_with:theme_id',
                'after_or_equal:today',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'theme_id.exists' => 'Tema yang dipilih tidak tersedia.',
            'event_date.required_with' => 'Tanggal hari H wajib diisi saat memilih tema.',
            'event_date.after_or_equal' => 'Hari H tidak boleh tanggal yang sudah lewat.',
        ];
    }
}