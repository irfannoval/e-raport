<?php

namespace App\Filament\Admin\Resources\SantriResource\Pages;

use App\Filament\Admin\Resources\SantriResource;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSantri extends EditRecord
{
    protected static string $resource = SantriResource::class;

    protected ?int $selectedKelasId = null;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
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
            $existingInTa->update(['kelas_id' => $kelas->id]);
        } else {
            AnggotaKelas::firstOrCreate([
                'kelas_id' => $kelas->id,
                'santri_id' => $this->record->id,
            ]);
        }
    }
}
