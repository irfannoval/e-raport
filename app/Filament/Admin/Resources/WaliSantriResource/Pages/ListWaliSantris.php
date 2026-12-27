<?php

namespace App\Filament\Admin\Resources\WaliSantriResource\Pages;

use App\Filament\Admin\Resources\WaliSantriResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWaliSantris extends ListRecords
{
    protected static string $resource = WaliSantriResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
