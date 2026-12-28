<?php

namespace App\Filament\Admin\Resources\TahunAjaranResource\Pages;

use App\Filament\Admin\Resources\TahunAjaranResource;
use App\Models\TahunAjaran;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditTahunAjaran extends EditRecord
{
    protected static string $resource = TahunAjaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action, TahunAjaran $record): void {
                    $reason = $record->deleteRestrictionReason();
                    if ($reason !== null) {
                        Notification::make()
                            ->title('Tidak Dapat Menghapus Tahun Ajaran')
                            ->body($reason)
                            ->danger()
                            ->send();

                        $action->halt();
                    }
                }),
        ];
    }
}
