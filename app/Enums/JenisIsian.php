<?php

namespace App\Enums;

enum JenisIsian: string
{
    case Angka = 'angka';
    case LulusBelum = 'lulus_belum';
    case Predikat = 'predikat';

    public function label(): string
    {
        return match ($this) {
            self::Angka => 'Angka (1–10)',
            self::LulusBelum => 'Lulus / Belum',
            self::Predikat => 'Predikat (SB/B/C/PB)',
        };
    }
}
