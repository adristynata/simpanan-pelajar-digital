<?php

namespace App\Http\Requests\Tenant;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminTenant() ?? false;
    }

    public function rules(): array
    {
        return [
            'student_id' => [
                'required',
                'integer',
                Rule::exists('students', 'id')->where('tenant_id', $this->user()->tenant_id),
            ],
            'type' => ['required', Rule::in(['deposit', 'withdrawal'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000000', 'decimal:0,2'],
            'idempotency_key' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.exists' => 'Siswa tidak ditemukan di sekolah ini.',
            'amount.gt' => 'Nominal harus lebih besar dari 0.',
            'amount.max' => 'Nominal terlalu besar.',
            'amount.decimal' => 'Nominal maksimal 2 angka di belakang koma.',
            'idempotency_key.uuid' => 'Kunci pengiriman tidak valid. Muat ulang halaman lalu coba lagi.',
        ];
    }
}