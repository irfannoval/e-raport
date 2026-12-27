<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Ustadz = 'ustadz';
    case Wali = 'wali';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Ustadz => 'Ustadz (Wali Kelas)',
            self::Wali => 'Wali Santri',
        };
    }

    public function panelPath(): string
    {
        return match ($this) {
            self::Admin => '/admin',
            self::Ustadz => '/ustadz',
            self::Wali => '/wali',
        };
    }
}
