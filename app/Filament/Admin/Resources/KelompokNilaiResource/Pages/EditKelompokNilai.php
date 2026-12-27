<?php

namespace App\Filament\Admin\Resources\KelompokNilaiResource\Pages;

use App\Filament\Admin\Resources\KelompokNilaiResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKelompokNilai extends EditRecord
{
    protected static string $resource = KelompokNilaiResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
