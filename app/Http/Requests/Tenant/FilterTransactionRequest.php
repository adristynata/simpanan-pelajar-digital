<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class FilterTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdminTenant() ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'type' => ['nullable', 'in:deposit,withdrawal,koreksi'],
            'student_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'type.in' => 'Jenis transaksi tidak dikenali.',
        ];
    }
}
