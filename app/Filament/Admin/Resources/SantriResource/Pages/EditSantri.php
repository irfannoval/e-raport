<?php

namespace App\Filament\Admin\Resources\SantriResource\Pages;

use App\Filament\Admin\Resources\SantriResource;
use App\Models\Santri;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSantri extends EditRecord
{
    protected static string $resource = SantriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Hapus Permanen')
                ->modalHeading('Hapus Santri Permanen')
                ->modalDescription('Data santri beserta riwayat kelas dan rapor draf akan dihapus permanen. Santri yang memiliki rapor Final tetap tidak bisa dihapus sebelum kuncinya dibuka.')
                ->using(function (DeleteAction $action, Santri $record): void {
                    $reason = $record->deleteRestrictionReason();
                    if ($reason !== null) {
                        Notification::make()
                            ->title('Tidak Dapat Menghapus Santri')
                            ->body($reason)
                            ->danger()
                            ->send();

                        $action->halt();
                    }

                    $record->deletePermanently();
                }),
        ];
    }
}
