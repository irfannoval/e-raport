<?php

namespace App\Filament\Admin\Pages;

use App\Enums\StatusSantri;
use App\Models\Santri;
use App\Models\Syahadah;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class KelulusanSyahadahPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?string $navigationLabel = 'Kelulusan & Syahadah';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $title = 'Kelulusan & Penerbitan Syahadah';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.admin.pages.kelulusan-syahadah-page';

    public ?int $santriId = null;

    public string $nomor = '';

    public string $tanggalLulus = '';

    public function mount(): void
    {
        $this->tanggalLulus = now()->toDateString();
    }

    public function getSantriListProperty()
    {
        return Santri::with('syahadah')->orderBy('nama')->get();
    }

    public function getSyahadahListProperty()
    {
        return Syahadah::with('santri')->orderByDesc('tanggal_lulus')->get();
    }

    public function terbitkan(): void
    {
        $this->validate([
            'santriId' => 'required|exists:santri,id',
            'nomor' => 'required|string|max:100',
            'tanggalLulus' => 'required|date',
        ]);

        $santri = Santri::findOrFail($this->santriId);
        $santri->update(['status' => StatusSantri::Lulus]);

        Syahadah::updateOrCreate(
            ['santri_id' => $santri->id],
            [
                'nomor' => trim($this->nomor),
                'tanggal_lulus' => $this->tanggalLulus,
            ]
        );

        Notification::make()->title("Syahadah untuk {$santri->nama} berhasil diterbitkan.")->success()->send();
        $this->nomor = '';
        $this->santriId = null;
    }
}
