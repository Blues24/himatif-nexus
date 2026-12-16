<?php

namespace App\Enums;

enum KegiatanTautanJenis: string
{
    case Gform = 'gform';
    case Gdrive = 'gdrive';

    public function label(): string
    {
        return match ($this) {
            self::Gform => 'Google Form (Pendaftaran)',
            self::Gdrive => 'Google Drive (Dokumentasi)',
        };
    }
}
