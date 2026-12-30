<?php

namespace App\Filament\Ustadz\Pages;

use App\Enums\JenisKelamin;
use App\Enums\StatusSantri;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\PengajarMapel;
use App\Models\Santri;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\WithFileUploads;
use App\Support\SpreadsheetCellHelper;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class KelolaSantriKelasPage extends Page
{
    use WithFileUploads;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?string $navigationLabel = 'Daftar Santri Kelas';

    protected static ?string $title = 'Kelola Daftar Santri Kelas (Wali Kelas)';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.ustadz.pages.kelola-santri-kelas-page';

    public static function canAccess(): bool
    {
        $ustadz = Auth::user()?->ustadz;
        if (! $ustadz || $ustadz->isPengajarOnly()) {
            return false;
        }

        $jabatan = strtolower(trim((string) $ustadz->jabatan));

        return $ustadz->kelasWali()->exists()
            || in_array($jabatan, ['wali kelas', 'wali kelas & pengajar'], true);
    }

    public ?int $kelasId = null;

    public ?int $existingSantriId = null;

    public $importFile = null;

    public array $newSantri = [
        'no_induk' => '',
        'nama' => '',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '',
    ];

    public function mount(): void
    {
        $this->kelasId = $this->kelasList->first()?->id;
    }

    public function getKelasListProperty()
    {
        $ustadz = Auth::user()?->ustadz;
        if (! $ustadz || ! $ustadz->canAccessWaliKelasFeatures()) {
            return collect();
        }

        return Kelas::with('tahunAjaran')
            ->where('wali_kelas_id', $ustadz->id)
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('nama')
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

    public function getSelectedKelasProperty(): ?Kelas
    {
        return $this->authorizedKelas($this->kelasId);
    }

    public function getAnggotaListProperty()
    {
        if (! $this->selectedKelas) {
            return collect();
        }

        return AnggotaKelas::with(['santri', 'rapor'])
            ->where('kelas_id', $this->selectedKelas->id)
            ->orderBy('id')
            ->get();
    }

    public function getAvailableSantriProperty()
    {
        if (! $this->selectedKelas) {
            return collect();
        }

        $existingInTaIds = AnggotaKelas::whereHas(
            'kelas',
            fn ($q) => $q->where('tahun_ajaran_id', $this->selectedKelas->tahun_ajaran_id)
        )->pluck('santri_id')->all();

        return Santri::where('status', StatusSantri::Aktif)
            ->whereNotIn('id', $existingInTaIds)
            ->orderBy('nama')
            ->get();
    }

    public function tambahSantriAda(): void
    {
        $kelas = $this->authorizedKelas($this->kelasId);
        if (! $kelas) {
            Notification::make()->title('Anda bukan wali kelas dari kelas ini.')->danger()->send();

            return;
        }

        if (! $this->existingSantriId) {
            Notification::make()->title('Pilih santri terlebih dahulu.')->warning()->send();

            return;
        }

        $santri = Santri::findOrFail($this->existingSantriId);

        $existingInTa = AnggotaKelas::with('kelas')
            ->where('santri_id', $santri->id)
            ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
            ->first();

        if ($existingInTa && $existingInTa->kelas_id !== $kelas->id) {
            Notification::make()
                ->title("{$santri->nama} sudah terdaftar di kelas {$existingInTa->kelas->nama} dan tidak dapat ditarik ke kelas ini.")
                ->danger()
                ->send();

            return;
        }

        AnggotaKelas::firstOrCreate([
            'kelas_id' => $kelas->id,
            'santri_id' => $santri->id,
        ]);
        Notification::make()->title("{$santri->nama} ditambahkan ke kelas {$kelas->nama}.")->success()->send();

        $this->existingSantriId = null;
    }

    public function tambahSantriBaru(): void
    {
        $kelas = $this->authorizedKelas($this->kelasId);
        if (! $kelas) {
            Notification::make()->title('Anda bukan wali kelas dari kelas ini.')->danger()->send();

            return;
        }

        $this->validate([
            'newSantri.no_induk' => 'required|string|max:30|unique:santri,no_induk',
            'newSantri.nama' => 'required|string|max:255',
            'newSantri.jenis_kelamin' => 'required|in:L,P',
            'newSantri.tanggal_lahir' => 'nullable|date',
        ]);

        DB::transaction(function () use ($kelas): void {
            $santri = Santri::create([
                'no_induk' => trim($this->newSantri['no_induk']),
                'nama' => trim($this->newSantri['nama']),
                'jenis_kelamin' => JenisKelamin::from($this->newSantri['jenis_kelamin']),
                'tanggal_lahir' => $this->newSantri['tanggal_lahir'] ?: null,
                'status' => StatusSantri::Aktif,
            ]);

            AnggotaKelas::firstOrCreate([
                'kelas_id' => $kelas->id,
                'santri_id' => $santri->id,
            ]);
        });

        Notification::make()->title("Santri baru {$this->newSantri['nama']} berhasil ditambahkan ke kelas {$kelas->nama}.")->success()->send();

        $this->newSantri = [
            'no_induk' => '',
            'nama' => '',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '',
        ];
    }

    public function hapusDariKelas(int $anggotaId): void
    {
        $kelas = $this->authorizedKelas($this->kelasId);
        if (! $kelas) {
            Notification::make()->title('Anda bukan wali kelas dari kelas ini.')->danger()->send();

            return;
        }

        $anggota = AnggotaKelas::with('rapor')
            ->where('id', $anggotaId)
            ->where('kelas_id', $kelas->id)
            ->first();

        if (! $anggota) {
            return;
        }

        if ($anggota->hasFinalRaporPeriodeBerjalan() || $anggota->rapor->contains(fn ($r) => $r->isFinal())) {
            Notification::make()->title('Santri tidak bisa dihapus karena rapornya sudah Final.')->danger()->send();

            return;
        }

        $anggota->deleteWithDraftRapor();
        Notification::make()->title('Santri dikeluarkan dari kelas.')->success()->send();
    }

    public function downloadTemplate(): StreamedResponse
    {
        $defaultKelas = $this->selectedKelas?->nama ?? '1 MDW';

        return response()->streamDownload(function () use ($defaultKelas): void {
            $tmpPath = tempnam(sys_get_temp_dir(), 'tpl_') . '.xlsx';
            $writer = new XlsxWriter();
            $writer->openToFile($tmpPath);
            $writer->addRow(SpreadsheetCellHelper::toSafeRow(['no_induk', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'kelas']));
            $writer->addRow(SpreadsheetCellHelper::toSafeRow(['2026001', 'Ahmad Fauzi', 'L', '2012-05-14', $defaultKelas]));
            $writer->addRow(SpreadsheetCellHelper::toSafeRow(['2026002', 'Siti Aminah', 'P', '2013-02-20', $defaultKelas]));
            $writer->close();

            readfile($tmpPath);
            @unlink($tmpPath);
        }, 'template-impor-santri.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function imporExcel(): void
    {
        $kelas = $this->authorizedKelas($this->kelasId);
        if (! $kelas) {
            Notification::make()->title('Anda bukan wali kelas dari kelas ini.')->danger()->send();

            return;
        }

        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,csv,txt|max:10240',
        ]);

        $ext = strtolower($this->importFile->getClientOriginalExtension());
        $path = $this->importFile->getRealPath();

        try {
            $reader = $ext === 'xlsx' ? new XlsxReader() : new CsvReader();
            $reader->open($path);

            $imported = 0;
            $skipped = 0;
            $skippedOtherClass = 0;
            $rowIndex = 0;

            DB::transaction(function () use ($reader, $kelas, &$imported, &$skipped, &$skippedOtherClass, &$rowIndex): void {
                foreach ($reader->getSheetIterator() as $sheet) {
                    foreach ($sheet->getRowIterator() as $row) {
                        $rowIndex++;
                        if ($rowIndex === 1) {
                            continue;
                        }

                        $cells = $row->toArray();
                        $noInduk = trim((string) ($cells[0] ?? ''));
                        $nama = trim((string) ($cells[1] ?? ''));
                        $jk = strtoupper(trim((string) ($cells[2] ?? '')));
                        $tgl = $cells[3] ?? null;
                        $kelasNama = trim((string) ($cells[4] ?? ''));

                        if ($noInduk === '' || $nama === '' || ! in_array($jk, ['L', 'P'], true)) {
                            $skipped++;
                            continue;
                        }

                        if ($kelasNama !== '' && strtolower($kelasNama) !== strtolower(trim($kelas->nama))) {
                            $skippedOtherClass++;
                            continue;
                        }

                        $tglValue = null;
                        if ($tgl instanceof \DateTimeInterface) {
                            $tglValue = $tgl->format('Y-m-d');
                        } elseif (is_string($tgl) && trim($tgl) !== '') {
                            $parsed = strtotime(trim($tgl));
                            $tglValue = $parsed ? date('Y-m-d', $parsed) : null;
                        }

                        $santri = Santri::where('no_induk', $noInduk)->first();

                        if ($santri) {
                            // Jangan menimpa biodata santri lama atau menariknya dari kelas lain
                            $existingInTa = AnggotaKelas::where('santri_id', $santri->id)
                                ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
                                ->first();

                            if ($existingInTa) {
                                if ($existingInTa->kelas_id !== $kelas->id) {
                                    $skippedOtherClass++;
                                } else {
                                    $skipped++;
                                }
                                continue;
                            }

                            AnggotaKelas::create([
                                'kelas_id' => $kelas->id,
                                'santri_id' => $santri->id,
                            ]);
                            $imported++;
                            continue;
                        }

                        $santri = Santri::create([
                            'no_induk' => $noInduk,
                            'nama' => $nama,
                            'jenis_kelamin' => $jk,
                            'tanggal_lahir' => $tglValue,
                            'status' => StatusSantri::Aktif,
                        ]);

                        AnggotaKelas::create([
                            'kelas_id' => $kelas->id,
                            'santri_id' => $santri->id,
                        ]);

                        $imported++;
                    }
                    break;
                }
            });

            $reader->close();
            $this->importFile = null;

            $msg = "Impor selesai: {$imported} santri masuk ke kelas {$kelas->nama}, {$skipped} baris dilewati.";
            if ($skippedOtherClass > 0) {
                $msg .= " {$skippedOtherClass} santri sudah terdaftar di kelas lain dan tidak ditarik.";
            }

            Notification::make()
                ->title($msg)
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal membaca file: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
}
