<?php

namespace App\Enums;

enum KeputusanKenaikan: string
{
    case Naik = 'naik';
    case Tinggal = 'tinggal';
    case Lulus = 'lulus';
    case Keluar = 'keluar';

    public function label(): string
    {
        return match ($this) {
            self::Naik => 'Naik Kelas',
            self::Tinggal => 'Tinggal Kelas',
            self::Lulus => 'Lulus',
            self::Keluar => 'Keluar',
        };
    }

    public function arabicLabel(): string
    {
        return match ($this) {
            self::Naik => 'ترقية / ناجح',
            self::Tinggal => 'إعادة الصف / راسب',
            self::Lulus => 'متخرج',
            self::Keluar => 'منسحب',
        };
    }
}
