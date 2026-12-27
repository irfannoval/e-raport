<?php

namespace App\Filament\Wali\Pages;

use App\Enums\StatusRapor;
use App\Models\Rapor;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class DaftarRaporAnakPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Rapor Anak';

    protected static ?string $title = 'Rapor Anak (Final)';

    protected string $view = 'filament.wali.pages.daftar-rapor-anak-page';

    public function getRaporListProperty()
    {
        $waliId = Auth::user()?->waliSantri?->id;
        if (! $waliId) {
            return collect();
        }

        return Rapor::with(['anggotaKelas.santri', 'anggotaKelas.kelas.tahunAjaran', 'periode'])
            ->where('status', StatusRapor::Final)
            ->whereHas('anggotaKelas.santri', fn ($q) => $q->where('wali_santri_id', $waliId))
            ->orderByDesc('periode_id')
            ->get();
    }
}
