<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransaksiStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'produk_id' => ['required', 'integer', 'exists:produk,produk_id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'nim_kelas' => ['required', 'string', 'max:50'],
            'no_whatsapp' => ['required', 'string', 'max:25'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'produk_id.required' => 'Produk wajib dipilih.',
            'produk_id.exists' => 'Produk tidak ditemukan.',
            'quantity.required' => 'Jumlah pesanan wajib diisi.',
            'quantity.min' => 'Jumlah pesanan minimal 1.',
            'quantity.max' => 'Jumlah pesanan maksimal 99.',
            'nama_pemesan.required' => 'Nama pemesan wajib diisi.',
            'nim_kelas.required' => 'NIM / kelas wajib diisi.',
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
        ];
    }
}
