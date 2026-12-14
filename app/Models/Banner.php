<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'title',
        'description',
        'image_path',
        'button_label',
        'button_url',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
