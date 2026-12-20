<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;

trait HasKegiatanValidation
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function getKegiatanRules(): array
    {
        return [
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'deskripsi_kegiatan' => ['required', 'string'],
            'tanggal_pelaksanaan' => ['required', 'date'],
            'waktu_pelaksanaan' => ['nullable', 'string', 'max:100'],
            'lokasi_kegiatan' => ['nullable', 'string', 'max:255'],
            'target_sasaran' => ['nullable', 'string', 'max:255'],
            'tautan_pendaftaran' => ['nullable', 'url', 'max:2048'],
            'tautan' => ['nullable', 'array', 'max:30'],
            'tautan.*.jenis' => ['required', 'string', 'in:gform,gdrive'],
            'tautan.*.label' => ['required', 'string', 'max:120'],
            'tautan.*.url' => ['required', 'url:http,https', 'max:2048', 'distinct'],
            'tautan.*.urutan' => ['nullable', 'integer', 'min:0', 'max:1000', 'distinct'],
            'sync_tautan' => ['nullable', 'boolean'],
            'manfaat_luaran' => ['nullable', 'array', 'max:20'],
            'manfaat_luaran.*' => ['required', 'string', 'max:255'],
            'sync_manfaat_luaran' => ['nullable', 'boolean'],
            'status_kegiatan' => ['required', 'string', 'in:rencana,berjalan,selesai'],
            'gambar_kegiatan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function getKegiatanMessages(): array
    {
        return [
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'deskripsi_kegiatan.required' => 'Deskripsi kegiatan wajib diisi.',
            'tanggal_pelaksanaan.required' => 'Tanggal pelaksanaan wajib diisi.',
            'tanggal_pelaksanaan.date' => 'Format tanggal pelaksanaan tidak valid.',
            'status_kegiatan.in' => 'Status kegiatan harus rencana, berjalan, atau selesai.',
            'tautan.array' => 'Tautan harus berupa array.',
            'tautan.max' => 'Maksimal 30 tautan yang dapat ditambahkan.',
            'tautan.*.jenis.required' => 'Jenis tautan wajib diisi.',
            'tautan.*.jenis.in' => 'Jenis tautan harus gform atau gdrive.',
            'tautan.*.label.required' => 'Label tautan wajib diisi.',
            'tautan.*.label.max' => 'Label tautan maksimal 120 karakter.',
            'tautan.*.url.required' => 'URL tautan wajib diisi.',
            'tautan.*.url.url' => 'URL tautan harus valid.',
            'tautan.*.url.max' => 'URL tautan maksimal 2048 karakter.',
            'tautan.*.url.distinct' => 'URL tautan tidak boleh duplikat.',
            'tautan.*.urutan.integer' => 'Urutan tautan harus berupa angka.',
            'tautan.*.urutan.min' => 'Urutan tautan minimal 0.',
            'tautan.*.urutan.max' => 'Urutan tautan maksimal 1000.',
            'tautan.*.urutan.distinct' => 'Urutan tautan tidak boleh duplikat.',
            'manfaat_luaran.array' => 'Manfaat & luaran program harus berupa daftar.',
            'manfaat_luaran.max' => 'Maksimal 20 poin manfaat & luaran program.',
            'manfaat_luaran.*.required' => 'Poin manfaat & luaran program tidak boleh kosong.',
            'manfaat_luaran.*.string' => 'Poin manfaat & luaran program harus berupa teks.',
            'manfaat_luaran.*.max' => 'Poin manfaat & luaran program maksimal 255 karakter.',
        ];
    }

    public function prepareForKegiatanValidation(): void
    {
        if ($this->boolean('sync_tautan') && ! $this->has('tautan')) {
            $this->merge(['tautan' => []]);
        }

        if ($this->boolean('sync_manfaat_luaran') && ! $this->has('manfaat_luaran')) {
            $this->merge(['manfaat_luaran' => []]);
        }
    }
}
