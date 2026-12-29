<?php

namespace App\Filament\Admin\Resources\SantriResource\Pages;

use App\Filament\Admin\Resources\SantriResource;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Santri;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditSantri extends EditRecord
{
    protected static string $resource = SantriResource::class;

    protected ?int $selectedKelasId = null;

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

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['kelas_id'] = $this->record->anggotaKelasTerbaru()?->kelas_id;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->selectedKelasId = isset($data['kelas_id']) && $data['kelas_id'] !== '' ? (int) $data['kelas_id'] : null;
        unset($data['kelas_id']);

        return $data;
    }

    protected function afterSave(): void
    {
        if (! $this->selectedKelasId) {
            return;
        }

        $kelas = Kelas::find($this->selectedKelasId);
        if (! $kelas) {
            return;
        }

        $existingInTa = AnggotaKelas::where('santri_id', $this->record->id)
            ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
            ->first();

        if ($existingInTa && $existingInTa->kelas_id !== $kelas->id) {
            if ($existingInTa->hasFinalRaporPeriodeBerjalan()) {
                Notification::make()
                    ->title('Kelas tidak diubah karena rapor periode berjalan sudah Final.')
                    ->danger()
                    ->send();

                return;
            }

            $existingInTa->update(['kelas_id' => $kelas->id]);
        } else {
            AnggotaKelas::firstOrCreate([
                'kelas_id' => $kelas->id,
                'santri_id' => $this->record->id,
            ]);
        }
    }
}
