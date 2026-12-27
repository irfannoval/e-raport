<?php

namespace App\Filament\Admin\Resources\UjianTahfidzResource\Pages;

use App\Filament\Admin\Resources\UjianTahfidzResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUjianTahfidz extends EditRecord
{
    protected static string $resource = UjianTahfidzResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
