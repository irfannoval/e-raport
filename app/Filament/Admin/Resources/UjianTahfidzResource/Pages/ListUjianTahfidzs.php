<?php

namespace App\Filament\Admin\Resources\UjianTahfidzResource\Pages;

use App\Filament\Admin\Resources\UjianTahfidzResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUjianTahfidzs extends ListRecords
{
    protected static string $resource = UjianTahfidzResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
