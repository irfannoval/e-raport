<?php

namespace App\Filament\Ustadz\Pages;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Services\KenaikanKelasService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class KenaikanKelasUstadzPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static ?string $navigationLabel = 'Kenaikan Kelas';

    protected static ?string $title = 'Finalisasi Kenaikan Kelas (Wali Kelas)';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.ustadz.pages.kenaikan-kelas-ustadz-page';

    public static function canAccess(): bool
    {
        $ustadz = Auth::user()?->ustadz;

        return $ustadz !== null && $ustadz->canAccessWaliKelasFeatures();
    }

    public ?int $kelasAsalId = null;

    public ?int $kelasTujuanId = null;

    /** @var array<int, array{anggota_id: int, no_induk: string, nama: string, keputusan: string, kelas_tujuan_id: int|null}> */
    public array $rows = [];

    public function mount(): void
    {
        $first = $this->kelasAsalList->first();
        if ($first) {
            $this->kelasAsalId = $first->id;
            $this->updatedKelasAsalId();
        }
    }

    public function getKelasAsalListProperty()
    {
        $ustadzId = Auth::user()?->ustadz?->id;
        if (! $ustadzId) {
            return collect();
        }

        return Kelas::with('tahunAjaran')
            ->where('wali_kelas_id', $ustadzId)
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('nama')
            ->get();
    }

    public function getKelasTujuanListProperty()
    {
        return Kelas::with('tahunAjaran')->orderByDesc('tahun_ajaran_id')->orderBy('nama')->get();
    }

    public function updatedKelasAsalId(): void
    {
        $this->rows = [];
        if (! $this->kelasAsalId) {
            return;
        }

        $ustadzId = Auth::user()?->ustadz?->id;
        $kelas = Kelas::where('id', $this->kelasAsalId)
            ->where('wali_kelas_id', $ustadzId)
            ->first();

        if (! $kelas) {
            return;
        }

        $anggotaList = AnggotaKelas::with('santri')
            ->where('kelas_id', $kelas->id)
            ->orderBy('id')
            ->get();

        foreach ($anggotaList as $a) {
            $this->rows[] = [
                'anggota_id' => $a->id,
                'no_induk' => $a->santri->no_induk,
                'nama' => $a->santri->nama,
                'keputusan' => $a->keputusan?->value ?? 'naik',
                'kelas_tujuan_id' => $this->kelasTujuanId,
            ];
        }
    }

    public function proses(): void
    {
        if (empty($this->rows) || ! $this->kelasAsalId) {
            Notification::make()->title('Pilih kelas yang Anda walikan terlebih dahulu.')->warning()->send();

            return;
        }

        $ustadzId = Auth::user()?->ustadz?->id;
        $allowed = Kelas::where('id', $this->kelasAsalId)->where('wali_kelas_id', $ustadzId)->exists();
        if (! $allowed) {
            Notification::make()->title('Anda bukan wali kelas dari kelas ini.')->danger()->send();

            return;
        }

        $summary = app(KenaikanKelasService::class)->proses($this->rows, $this->kelasTujuanId);

        Notification::make()
            ->title("Kenaikan kelas diproses: Naik {$summary['naik']}, Tinggal {$summary['tinggal']}, Lulus {$summary['lulus']}, Keluar {$summary['keluar']}.")
            ->success()
            ->send();

        $this->updatedKelasAsalId();
    }
}
