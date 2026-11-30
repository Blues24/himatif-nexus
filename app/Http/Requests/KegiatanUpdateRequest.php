<?php

namespace App\Http\Requests;

use App\Models\Kegiatan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class KegiatanUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', Kegiatan::find($this->route('kegiatan'))) ?? false;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'deskripsi_kegiatan' => ['required', 'string'],
            'tanggal_pelaksanaan' => ['required', 'date'],
            'status_kegiatan' => ['required', 'string', 'in:rencana,berjalan,selesai'],
            'gambar_kegiatan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'deskripsi_kegiatan.required' => 'Deskripsi kegiatan wajib diisi.',
            'tanggal_pelaksanaan.required' => 'Tanggal pelaksanaan wajib diisi.',
            'tanggal_pelaksanaan.date' => 'Format tanggal pelaksanaan tidak valid.',
            'status_kegiatan.in' => 'Status kegiatan harus rencana, berjalan, atau selesai.',
        ];
    }
}
