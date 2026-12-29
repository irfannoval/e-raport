<?php

namespace App\Filament\Admin\Pages;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\KenaikanKelasService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class KenaikanKelasPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static ?string $navigationLabel = 'Kenaikan Kelas';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $title = 'Kenaikan Kelas & Penempatan Tahun Baru';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.admin.pages.kenaikan-kelas-page';

    public static function canAccess(): bool
    {
        return true;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    public ?int $kelasAsalId = null;

    public ?int $kelasTujuanId = null;

    /** @var array<int, array{anggota_id: int, no_induk: string, nama: string, keputusan: string, kelas_tujuan_id: int|null}> */
    public array $rows = [];

    public function getKelasListProperty()
    {
        return Kelas::with('tahunAjaran')->orderByDesc('tahun_ajaran_id')->orderBy('nama')->get();
    }

    public function getKelasTujuanListProperty()
    {
        if (! $this->kelasAsalId) {
            return collect();
        }

        $kelasAsal = Kelas::with('tahunAjaran')->find($this->kelasAsalId);
        if (! $kelasAsal) {
            return collect();
        }

        return app(KenaikanKelasService::class)->getKelasTujuanOptionsFor($kelasAsal);
    }

    public function updatedKelasAsalId(): void
    {
        $this->rows = [];
        if (! $this->kelasAsalId) {
            return;
        }

        $anggotaList = AnggotaKelas::with('santri')
            ->where('kelas_id', $this->kelasAsalId)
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
        if (empty($this->rows)) {
            Notification::make()->title('Pilih kelas asal terlebih dahulu.')->warning()->send();

            return;
        }

        try {
            $summary = app(KenaikanKelasService::class)->proses($this->rows, $this->kelasTujuanId, $this->kelasAsalId);
        } catch (\RuntimeException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        Notification::make()
            ->title("Selesai: Naik {$summary['naik']}, Tinggal {$summary['tinggal']}, Lulus {$summary['lulus']}, Keluar {$summary['keluar']}.")
            ->success()
            ->send();

        $this->updatedKelasAsalId();
    }
}
