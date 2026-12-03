<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PenyewaanAlatStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'inventaris_alat_id' => ['required', 'integer', 'exists:inventaris_alat,inventaris_id'],
            'jumlah_pinjam' => ['required', 'integer', 'min:1'],
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_kembali' => ['required', 'date', 'after:tanggal_pinjam'],
            'nama_peminjam' => ['required', 'string', 'max:100'],
            'nim_organisasi' => ['required', 'string', 'max:100'],
            'no_whatsapp' => ['required', 'string', 'max:25'],
            'keperluan' => ['required', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'inventaris_alat_id.exists' => 'Alat inventaris tidak ditemukan.',
            'jumlah_pinjam.min' => 'Jumlah sewa minimal 1.',
            'tanggal_pinjam.required' => 'Tanggal sewa wajib diisi.',
            'tanggal_kembali.required' => 'Tanggal kembali wajib diisi.',
            'tanggal_kembali.after' => 'Tanggal kembali harus setelah tanggal sewa.',
            'nama_peminjam.required' => 'Nama peminjam wajib diisi.',
            'nim_organisasi.required' => 'NIM / organisasi wajib diisi.',
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'keperluan.required' => 'Keperluan penggunaan wajib diisi.',
        ];
    }
}
