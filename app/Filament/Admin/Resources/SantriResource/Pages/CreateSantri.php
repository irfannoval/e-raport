<?php

namespace App\Filament\Admin\Resources\SantriResource\Pages;

use App\Filament\Admin\Resources\SantriResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSantri extends CreateRecord
{
    protected static string $resource = SantriResource::class;

    public static function canAccess(array $parameters = []): bool
    {
        return false;
    }
}
