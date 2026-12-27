<?php

namespace App\Filament\Admin\Resources\KelompokNilaiResource\Pages;

use App\Filament\Admin\Resources\KelompokNilaiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKelompokNilais extends ListRecords
{
    protected static string $resource = KelompokNilaiResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
