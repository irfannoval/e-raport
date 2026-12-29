<?php

namespace App\Filament\Admin\Resources\SantriResource\Pages;

use App\Filament\Admin\Resources\SantriResource;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use Filament\Resources\Pages\CreateRecord;

class CreateSantri extends CreateRecord
{
    protected static string $resource = SantriResource::class;

    protected ?int $selectedKelasId = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->selectedKelasId = isset($data['kelas_id']) && $data['kelas_id'] !== '' ? (int) $data['kelas_id'] : null;
        unset($data['kelas_id']);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (! $this->selectedKelasId) {
            return;
        }

        $kelas = Kelas::find($this->selectedKelasId);
        if (! $kelas) {
            return;
        }

        AnggotaKelas::firstOrCreate([
            'kelas_id' => $kelas->id,
            'santri_id' => $this->record->id,
        ]);
    }
}
