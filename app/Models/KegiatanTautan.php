<?php

namespace App\Models;

use App\Enums\KegiatanTautanJenis;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kegiatan_id
 * @property KegiatanTautanJenis|string $jenis
 * @property string $label
 * @property string $url
 * @property int $urutan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class KegiatanTautan extends Model
{
    use HasFactory;

    protected $table = 'kegiatan_tautan';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'kegiatan_id',
        'jenis',
        'label',
        'url',
        'urutan',
    ];

    /**
     * @return array<string, string|class-string|mixed>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'jenis' => KegiatanTautanJenis::class,
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'kegiatan_id', 'kegiatan_id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('urutan')->orderBy('id');
    }
}
