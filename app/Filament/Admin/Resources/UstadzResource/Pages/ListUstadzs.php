<?php

namespace App\Filament\Admin\Resources\UstadzResource\Pages;

use App\Filament\Admin\Resources\UstadzResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUstadzs extends ListRecords
{
    protected static string $resource = UstadzResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
