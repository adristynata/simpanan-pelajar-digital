<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class ReverseTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminTenant() ?? false;
    }

    public function rules(): array
    {
        return [
            'notes' => ['required', 'string', 'max:255'],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'notes.required' => 'Alasan koreksi wajib diisi.',
            'idempotency_key.uuid' => 'Kunci pengiriman tidak valid. Muat ulang halaman lalu coba lagi.',
        ];
    }
}
