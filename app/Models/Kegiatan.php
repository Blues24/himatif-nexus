<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kegiatan extends Model
{
    use HasFactory;

    protected $table = 'kegiatan';

    protected $primaryKey = 'kegiatan_id';

    public $incrementing = true;

    protected $keyType = 'int';

    /** @var array<string> */
    protected $fillable = [
        'nama_kegiatan',
        'deskripsi_kegiatan',
        'tanggal_pelaksanaan',
        'waktu_pelaksanaan',
        'lokasi_kegiatan',
        'target_sasaran',
        'tautan_pendaftaran',
        'judul_dokumentasi',
        'deskripsi_dokumentasi',
        'tautan_dokumentasi',
        'manfaat_luaran',
        'status_kegiatan',
        'gambar_kegiatan',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_pelaksanaan' => 'date:Y-m-d',
            'manfaat_luaran' => 'array',
        ];
    }

    public function tautan(): HasMany
    {
        return $this->hasMany(KegiatanTautan::class, 'kegiatan_id', 'kegiatan_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }
}
