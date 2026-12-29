<?php

namespace App\Filament\Admin\Resources\TahunAjaranResource\Pages;

use App\Filament\Admin\Resources\TahunAjaranResource;
use App\Models\Periode;
use Database\Seeders\KelasSeeder;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateTahunAjaran extends CreateRecord
{
    protected static string $resource = TahunAjaranResource::class;

    protected function afterCreate(): void
    {
        $ta = $this->record;

        KelasSeeder::seedForTahunAjaran($ta);

        Periode::firstOrCreate(
            ['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 1'],
            ['is_aktif' => false]
        );

        Periode::firstOrCreate(
            ['tahun_ajaran_id' => $ta->id, 'nama' => 'Semester 2'],
            ['is_aktif' => false]
        );

        Notification::make()
            ->title("Tahun ajaran {$ta->nama} siap digunakan")
            ->body('6 kelas (1–3 MDW & 1–3 MDU) serta Semester 1 & Semester 2 dibuat otomatis.')
            ->success()
            ->send();
    }
}
