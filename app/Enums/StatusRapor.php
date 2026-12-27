<?php

namespace App\Enums;

enum StatusRapor: string
{
    case Draf = 'draf';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Final => 'Final',
        };
    }
}
