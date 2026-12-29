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

    /** @var array<int, array{anggota_id: int, no_induk: string, nama: string, keputusan: string, kelas_tujuan_id: int|null, s2_final: bool}> */
    public array $rows = [];

    public bool $hasNextTahunAjaran = false;

    public ?string $nextTahunAjaranNama = null;

    public bool $hasSemester2 = false;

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
        $this->kelasTujuanId = null;
        $this->hasNextTahunAjaran = false;
        $this->nextTahunAjaranNama = null;
        $this->hasSemester2 = false;

        if (! $this->kelasAsalId) {
            return;
        }

        $ustadzId = Auth::user()?->ustadz?->id;
        $kelas = Kelas::with('tahunAjaran')
            ->where('id', $this->kelasAsalId)
            ->where('wali_kelas_id', $ustadzId)
            ->first();

        if (! $kelas) {
            return;
        }

        $nextTa = app(KenaikanKelasService::class)->getNextTahunAjaran($kelas->tahunAjaran);
        $this->hasNextTahunAjaran = $nextTa !== null;
        $this->nextTahunAjaranNama = $nextTa?->nama;

        if ($nextTa) {
            $nextMap = [
                '1 MDW' => '2 MDW',
                '2 MDW' => '3 MDW',
                '3 MDW' => '1 MDU',
                '1 MDU' => '2 MDU',
                '2 MDU' => '3 MDU',
            ];
            $suggestedName = $nextMap[strtoupper(trim($kelas->tingkat))] ?? null;
            if ($suggestedName) {
                $this->kelasTujuanId = Kelas::where('tahun_ajaran_id', $nextTa->id)
                    ->where('tingkat', $suggestedName)
                    ->value('id');
            }
        }

        $semester2 = \App\Models\Periode::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->orderBy('tanggal_mulai')
            ->orderBy('id')
            ->get()
            ->get(1);

        $this->hasSemester2 = $semester2 !== null;

        $anggotaList = AnggotaKelas::with(['santri', 'rapor'])
            ->where('kelas_id', $kelas->id)
            ->orderBy('id')
            ->get();

        foreach ($anggotaList as $a) {
            $s2Final = $semester2 !== null && $a->rapor->contains(
                fn ($r) => $r->periode_id === $semester2->id && $r->isFinal()
            );

            $this->rows[] = [
                'anggota_id' => $a->id,
                'no_induk' => $a->santri->no_induk,
                'nama' => $a->santri->nama,
                'keputusan' => $a->keputusan?->value ?? 'naik',
                'kelas_tujuan_id' => $this->kelasTujuanId,
                's2_final' => $s2Final,
            ];
        }
    }

    public function proses(): void
    {
        if (empty($this->rows) || ! $this->kelasAsalId) {
            Notification::make()->title('Pilih kelas yang Anda walikan terlebih dahulu.')->warning()->send();

            return;
        }

        $ustadz = Auth::user()?->ustadz;
        if (! $ustadz || ! $ustadz->canAccessWaliKelasFeatures()) {
            Notification::make()->title('Anda tidak memiliki akses wali kelas.')->danger()->send();

            return;
        }

        $kelas = Kelas::where('id', $this->kelasAsalId)
            ->where('wali_kelas_id', $ustadz->id)
            ->first();

        if (! $kelas) {
            Notification::make()->title('Anda bukan wali kelas dari kelas ini.')->danger()->send();

            return;
        }

        $validAnggotaIds = AnggotaKelas::where('kelas_id', $kelas->id)
            ->pluck('id')
            ->all();

        foreach ($this->rows as $row) {
            $anggotaId = isset($row['anggota_id']) ? (int) $row['anggota_id'] : 0;
            if (! in_array($anggotaId, $validAnggotaIds, true)) {
                Notification::make()->title('Ditemukan santri yang tidak terdaftar pada kelas ini.')->danger()->send();

                return;
            }
        }

        try {
            $summary = app(KenaikanKelasService::class)->proses($this->rows, $this->kelasTujuanId, $kelas->id);
        } catch (\RuntimeException $e) {
            Notification::make()
                ->title($e->getMessage())
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title("Kenaikan kelas diproses: Naik {$summary['naik']}, Tinggal {$summary['tinggal']}, Lulus {$summary['lulus']}, Keluar {$summary['keluar']}.")
            ->success()
            ->send();

        $this->updatedKelasAsalId();
    }
}
