<?php

namespace App\Filament\Ustadz\Pages;

use App\Enums\JenisIsian;
use App\Enums\StatusRapor;
use App\Models\AnggotaKelas;
use App\Models\BankKalimat;
use App\Models\CapaianTahfidz;
use App\Models\Kelas;
use App\Models\Komponen;
use App\Models\Nilai;
use App\Models\Periode;
use App\Models\Rapor;
use App\Services\FinalisasiRaporService;
use App\Services\RaporCalculatorService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InputNilaiKelasPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?string $navigationLabel = 'Rapor & Finalisasi (Wali Kelas)';

    protected static ?string $title = 'Rapor Santri, Tahfidz, Kehadiran & Finalisasi';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.ustadz.pages.input-nilai-kelas-page';

    public static function canAccess(): bool
    {
        $ustadz = Auth::user()?->ustadz;

        return $ustadz !== null && $ustadz->canAccessWaliKelasFeatures();
    }

    public ?int $kelasId = null;

    public ?int $periodeId = null;

    public ?int $anggotaId = null;

    /** @var array<int, array{nilai_harian: mixed, nilai_ujian: mixed, huruf: string|null}> */
    public array $nilaiInputs = [];

    public array $kehadiran = ['sakit' => 0, 'izin' => 0, 'alpa' => 0, 'catatan' => ''];

    public array $tahfidz = [
        'juz_awal' => null,
        'surat_awal' => '',
        'ayat_awal' => null,
        'jumlah_hafalan' => null,
        'surat_akhir' => '',
        'ayat_akhir' => null,
    ];

    public bool $isFinal = false;

    public array $kelengkapan = ['terisi' => 0, 'total' => 0, 'persen' => 0, 'kosong' => []];

    public function mount(): void
    {
        $this->periodeId = Periode::aktif()?->id ?? $this->periodeList->first()?->id;

        $firstKelas = $this->kelasList->first();
        if ($firstKelas) {
            $this->kelasId = $firstKelas->id;
            $firstAnggota = $this->anggotaList->first();
            if ($firstAnggota) {
                $this->anggotaId = $firstAnggota->id;
                $this->loadRaporData();
            }
        }
    }

    public function getKelasListProperty()
    {
        $ustadzId = Auth::user()?->ustadz?->id;
        if (! $ustadzId) {
            return collect();
        }

        return Kelas::with('tahunAjaran')
            ->where('wali_kelas_id', $ustadzId)
            ->orderByDesc('tahun_ajaran_id')
            ->get();
    }

    public function getPeriodeListProperty()
    {
        return Periode::with('tahunAjaran')->orderByDesc('is_aktif')->orderByDesc('id')->get();
    }

    public function getAnggotaListProperty()
    {
        if (! $this->kelasId || ! $this->authorizedKelas($this->kelasId)) {
            return collect();
        }

        return AnggotaKelas::with('santri')
            ->where('kelas_id', $this->kelasId)
            ->orderBy('id')
            ->get();
    }

    public function getKomponenListProperty()
    {
        $kelas = $this->kelasId ? $this->authorizedKelas($this->kelasId) : null;
        if (! $kelas) {
            return collect();
        }

        return Komponen::with('kelompokNilai')
            ->untukTingkat($kelas->tingkat ?? '')
            ->get();
    }

    protected function authorizedKelas(?int $kelasId): ?Kelas
    {
        if (! $kelasId) {
            return null;
        }

        $ustadz = Auth::user()?->ustadz;
        if (! $ustadz || ! $ustadz->canAccessWaliKelasFeatures()) {
            return null;
        }

        return Kelas::where('id', $kelasId)
            ->where('wali_kelas_id', $ustadz->id)
            ->first();
    }

    protected function authorizedAnggota(?int $anggotaId, ?Kelas $kelas): ?AnggotaKelas
    {
        if (! $anggotaId || ! $kelas) {
            return null;
        }

        return AnggotaKelas::where('id', $anggotaId)
            ->where('kelas_id', $kelas->id)
            ->first();
    }

    public function getBankKalimatProperty()
    {
        return BankKalimat::orderBy('kategori')->get();
    }

    public function updatedKelasId(): void
    {
        $this->anggotaId = $this->anggotaList->first()?->id;
        $this->loadRaporData();
    }

    public function updatedPeriodeId(): void
    {
        $this->loadRaporData();
    }

    public function updatedAnggotaId(): void
    {
        $this->loadRaporData();
    }

    public function applyBankKalimat(string $kalimat): void
    {
        $kelas = $this->authorizedKelas($this->kelasId);
        $anggota = $this->authorizedAnggota($this->anggotaId, $kelas);
        if (! $anggota || ! $this->periodeId) {
            return;
        }

        $isFinalDb = Rapor::where('anggota_kelas_id', $anggota->id)
            ->where('periode_id', $this->periodeId)
            ->where('status', StatusRapor::Final)
            ->exists();

        if ($isFinalDb) {
            $this->isFinal = true;

            return;
        }

        $this->kehadiran['catatan'] = $kalimat;
    }

    public function loadRaporData(): void
    {
        $this->nilaiInputs = [];
        $this->kehadiran = ['sakit' => 0, 'izin' => 0, 'alpa' => 0, 'catatan' => ''];
        $this->tahfidz = [
            'juz_awal' => null,
            'surat_awal' => '',
            'ayat_awal' => null,
            'jumlah_hafalan' => null,
            'surat_akhir' => '',
            'ayat_akhir' => null,
        ];
        $this->isFinal = false;
        $this->kelengkapan = ['terisi' => 0, 'total' => 0, 'persen' => 0, 'kosong' => []];

        if (! $this->anggotaId || ! $this->periodeId) {
            return;
        }

        $kelas = $this->authorizedKelas($this->kelasId);
        $anggota = $this->authorizedAnggota($this->anggotaId, $kelas);
        if (! $anggota) {
            return;
        }

        $rapor = Rapor::with(['nilai', 'capaianTahfidz'])
            ->where('anggota_kelas_id', $anggota->id)
            ->where('periode_id', $this->periodeId)
            ->first();

        $this->isFinal = $rapor?->isFinal() ?? false;

        if ($rapor) {
            $this->kehadiran = [
                'sakit' => $rapor->sakit,
                'izin' => $rapor->izin,
                'alpa' => $rapor->alpa,
                'catatan' => $rapor->catatan ?? '',
            ];

            if ($rapor->capaianTahfidz) {
                $t = $rapor->capaianTahfidz;
                $this->tahfidz = [
                    'juz_awal' => $t->juz_awal !== null ? (float) $t->juz_awal : null,
                    'surat_awal' => $t->surat_awal ?? '',
                    'ayat_awal' => $t->ayat_awal,
                    'jumlah_hafalan' => $t->jumlah_hafalan !== null ? (float) $t->jumlah_hafalan : null,
                    'surat_akhir' => $t->surat_akhir ?? '',
                    'ayat_akhir' => $t->ayat_akhir,
                ];
            }

            $this->kelengkapan = app(RaporCalculatorService::class)->hitungKelengkapan($rapor);
        }

        $nilaiMap = $rapor ? $rapor->nilai->keyBy('komponen_id') : collect();
        foreach ($this->komponenList as $komponen) {
            $n = $nilaiMap->get($komponen->id);
            $this->nilaiInputs[$komponen->id] = [
                'nilai_harian' => $n?->nilai_harian !== null ? (float) $n->nilai_harian : null,
                'nilai_ujian' => $n?->nilai_ujian !== null ? (float) $n->nilai_ujian : null,
                'huruf' => $n?->huruf ?? '',
            ];
        }
    }

    public function save(): void
    {
        if (! $this->kelasId || ! $this->anggotaId || ! $this->periodeId) {
            return;
        }

        $kelas = $this->authorizedKelas($this->kelasId);
        if (! $kelas) {
            Notification::make()->title('Anda bukan wali kelas dari kelas ini.')->danger()->send();

            return;
        }

        $anggota = $this->authorizedAnggota($this->anggotaId, $kelas);
        if (! $anggota) {
            Notification::make()->title('Santri tidak terdaftar pada kelas ini.')->danger()->send();

            return;
        }

        $periode = Periode::find($this->periodeId);
        if (! $periode) {
            Notification::make()->title('Periode tidak valid.')->danger()->send();

            return;
        }

        $komponenList = Komponen::with('kelompokNilai')
            ->untukTingkat($kelas->tingkat ?? '')
            ->get();

        // Validasi angka 1-10 & kehadiran >= 0
        foreach ($komponenList as $komponen) {
            $input = $this->nilaiInputs[$komponen->id] ?? [];
            if ($komponen->kelompokNilai?->jenis_isian === JenisIsian::Angka) {
                foreach (['nilai_harian', 'nilai_ujian'] as $field) {
                    $val = $input[$field] ?? null;
                    if ($val !== null && $val !== '') {
                        $num = (float) $val;
                        if ($num < 1 || $num > 10) {
                            Notification::make()
                                ->title("Nilai {$komponen->nama} ({$field}) harus di antara 1 sampai 10.")
                                ->danger()
                                ->send();

                            return;
                        }
                    }
                }
            }
        }

        foreach (['sakit', 'izin', 'alpa'] as $absen) {
            if ((int) ($this->kehadiran[$absen] ?? 0) < 0) {
                Notification::make()->title('Angka kehadiran tidak boleh negatif.')->danger()->send();

                return;
            }
        }

        $blockedFinal = false;

        DB::transaction(function () use ($anggota, $periode, $komponenList, &$blockedFinal): void {
            $rapor = Rapor::where('anggota_kelas_id', $anggota->id)
                ->where('periode_id', $periode->id)
                ->lockForUpdate()
                ->first();

            if ($rapor && $rapor->isFinal()) {
                $blockedFinal = true;

                return;
            }

            if (! $rapor) {
                $rapor = Rapor::create([
                    'anggota_kelas_id' => $anggota->id,
                    'periode_id' => $periode->id,
                    'status' => StatusRapor::Draf,
                ]);
            }

            $rapor->update([
                'sakit' => (int) ($this->kehadiran['sakit'] ?? 0),
                'izin' => (int) ($this->kehadiran['izin'] ?? 0),
                'alpa' => (int) ($this->kehadiran['alpa'] ?? 0),
                'catatan' => $this->kehadiran['catatan'] ?: null,
            ]);

            foreach ($komponenList as $komponen) {
                $input = $this->nilaiInputs[$komponen->id] ?? [];
                $isAngka = $komponen->kelompokNilai?->jenis_isian === JenisIsian::Angka;

                Nilai::updateOrCreate(
                    ['rapor_id' => $rapor->id, 'komponen_id' => $komponen->id],
                    [
                        'nilai_harian' => $isAngka && ($input['nilai_harian'] ?? '') !== '' ? $input['nilai_harian'] : null,
                        'nilai_ujian' => $isAngka && ($input['nilai_ujian'] ?? '') !== '' ? $input['nilai_ujian'] : null,
                        'huruf' => ! $isAngka ? ($input['huruf'] ?: null) : null,
                    ]
                );
            }

            CapaianTahfidz::updateOrCreate(
                ['rapor_id' => $rapor->id],
                [
                    'juz_awal' => $this->tahfidz['juz_awal'] !== '' ? $this->tahfidz['juz_awal'] : null,
                    'surat_awal' => $this->tahfidz['surat_awal'] ?: null,
                    'ayat_awal' => $this->tahfidz['ayat_awal'] !== '' ? $this->tahfidz['ayat_awal'] : null,
                    'jumlah_hafalan' => $this->tahfidz['jumlah_hafalan'] !== '' ? $this->tahfidz['jumlah_hafalan'] : null,
                    'surat_akhir' => $this->tahfidz['surat_akhir'] ?: null,
                    'ayat_akhir' => $this->tahfidz['ayat_akhir'] !== '' ? $this->tahfidz['ayat_akhir'] : null,
                ]
            );
        });

        if ($blockedFinal) {
            $this->isFinal = true;
            Notification::make()->title('Rapor sudah Final dan terkunci.')->danger()->send();

            return;
        }

        $this->loadRaporData();
        Notification::make()->title("Nilai, tahfidz, dan kehadiran tersimpan ({$this->kelengkapan['persen']}% lengkap).")->success()->send();
    }

    public function finalisasiKelas(): void
    {
        if (! $this->kelasId || ! $this->periodeId) {
            return;
        }

        $kelas = $this->authorizedKelas($this->kelasId);
        if (! $kelas) {
            Notification::make()->title('Anda bukan wali kelas dari kelas ini.')->danger()->send();

            return;
        }

        $periode = Periode::find($this->periodeId);
        if (! $periode) {
            Notification::make()->title('Periode tidak valid.')->danger()->send();

            return;
        }

        $result = app(FinalisasiRaporService::class)->finalisasiKelas($kelas, $periode);

        if ($result['ok']) {
            Notification::make()->title($result['message'])->success()->send();
            $this->loadRaporData();
        } else {
            $detail = collect($result['kekurangan'])
                ->map(fn ($mapel, $nama) => "{$nama}: " . count($mapel) . ' mapel kosong')
                ->implode('; ');
            Notification::make()
                ->title($result['message'])
                ->body($detail)
                ->danger()
                ->persistent()
                ->send();
        }
    }
}
