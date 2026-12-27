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
use OpenSpout\Common\Entity\Row;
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

    protected static ?string $title = 'Kelola Daftar Santri Kelas yang Diajar';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.ustadz.pages.kelola-santri-kelas-page';

    public static function canAccess(): bool
    {
        $ustadz = Auth::user()?->ustadz;

        return $ustadz !== null && ($ustadz->kelasWali()->exists() || $ustadz->pengajarMapel()->exists());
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
        $ustadzId = Auth::user()?->ustadz?->id;
        if (! $ustadzId) {
            return collect();
        }

        $kelasMapelIds = PengajarMapel::where('ustadz_id', $ustadzId)->pluck('kelas_id')->all();

        return Kelas::with(['tahunAjaran', 'pengajarMapel' => fn ($q) => $q->where('ustadz_id', $ustadzId)->with('komponen')])
            ->where(function ($q) use ($ustadzId, $kelasMapelIds): void {
                $q->where('wali_kelas_id', $ustadzId);
                if (! empty($kelasMapelIds)) {
                    $q->orWhereIn('id', $kelasMapelIds);
                }
            })
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('nama')
            ->get();
    }

    public function getSelectedKelasProperty(): ?Kelas
    {
        if (! $this->kelasId) {
            return null;
        }

        return $this->kelasList->firstWhere('id', $this->kelasId);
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

        $existingIds = $this->anggotaList->pluck('santri_id')->all();

        return Santri::where('status', StatusSantri::Aktif)
            ->whereNotIn('id', $existingIds)
            ->orderBy('nama')
            ->get();
    }

    public function tambahSantriAda(): void
    {
        if (! $this->selectedKelas || ! $this->existingSantriId) {
            Notification::make()->title('Pilih kelas dan santri terlebih dahulu.')->warning()->send();

            return;
        }

        $kelas = $this->selectedKelas;
        $santri = Santri::findOrFail($this->existingSantriId);

        $existingInTa = AnggotaKelas::where('santri_id', $santri->id)
            ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
            ->first();

        if ($existingInTa && $existingInTa->kelas_id !== $kelas->id) {
            $existingInTa->update(['kelas_id' => $kelas->id]);
            Notification::make()->title("{$santri->nama} dipindahkan ke kelas {$kelas->nama}.")->success()->send();
        } else {
            AnggotaKelas::firstOrCreate([
                'kelas_id' => $kelas->id,
                'santri_id' => $santri->id,
            ]);
            Notification::make()->title("{$santri->nama} ditambahkan ke kelas {$kelas->nama}.")->success()->send();
        }

        $this->existingSantriId = null;
    }

    public function tambahSantriBaru(): void
    {
        if (! $this->selectedKelas) {
            return;
        }

        $this->validate([
            'newSantri.no_induk' => 'required|string|max:30|unique:santri,no_induk',
            'newSantri.nama' => 'required|string|max:255',
            'newSantri.jenis_kelamin' => 'required|in:L,P',
            'newSantri.tanggal_lahir' => 'nullable|date',
        ]);

        $kelas = $this->selectedKelas;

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
        if (! $this->selectedKelas) {
            return;
        }

        $anggota = AnggotaKelas::with('rapor')
            ->where('id', $anggotaId)
            ->where('kelas_id', $this->selectedKelas->id)
            ->first();

        if (! $anggota) {
            return;
        }

        if ($anggota->rapor->contains(fn ($r) => $r->isFinal())) {
            Notification::make()->title('Santri tidak bisa dihapus karena rapornya sudah Final.')->danger()->send();

            return;
        }

        $anggota->delete();
        Notification::make()->title('Santri dikeluarkan dari kelas.')->success()->send();
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $tmpPath = tempnam(sys_get_temp_dir(), 'tpl_') . '.xlsx';
            $writer = new XlsxWriter();
            $writer->openToFile($tmpPath);
            $writer->addRow(Row::fromValues(['no_induk', 'nama', 'jenis_kelamin', 'tanggal_lahir']));
            $writer->addRow(Row::fromValues(['2026001', 'Ahmad Fauzi', 'L', '2012-05-14']));
            $writer->addRow(Row::fromValues(['2026002', 'Siti Aminah', 'P', '2013-02-20']));
            $writer->close();

            readfile($tmpPath);
            @unlink($tmpPath);
        }, 'template-impor-santri.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function imporExcel(): void
    {
        if (! $this->selectedKelas) {
            Notification::make()->title('Pilih kelas terlebih dahulu.')->warning()->send();

            return;
        }

        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,csv,txt|max:10240',
        ]);

        $kelas = $this->selectedKelas;
        $ext = strtolower($this->importFile->getClientOriginalExtension());
        $path = $this->importFile->getRealPath();

        try {
            $reader = $ext === 'xlsx' ? new XlsxReader() : new CsvReader();
            $reader->open($path);

            $imported = 0;
            $skipped = 0;
            $rowIndex = 0;

            DB::transaction(function () use ($reader, $kelas, &$imported, &$skipped, &$rowIndex): void {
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

                        if ($noInduk === '' || $nama === '' || ! in_array($jk, ['L', 'P'], true)) {
                            $skipped++;
                            continue;
                        }

                        $tglValue = null;
                        if ($tgl instanceof \DateTimeInterface) {
                            $tglValue = $tgl->format('Y-m-d');
                        } elseif (is_string($tgl) && trim($tgl) !== '') {
                            $parsed = strtotime(trim($tgl));
                            $tglValue = $parsed ? date('Y-m-d', $parsed) : null;
                        }

                        $santri = Santri::updateOrCreate(
                            ['no_induk' => $noInduk],
                            [
                                'nama' => $nama,
                                'jenis_kelamin' => $jk,
                                'tanggal_lahir' => $tglValue,
                                'status' => StatusSantri::Aktif,
                            ]
                        );

                        $existingInTa = AnggotaKelas::where('santri_id', $santri->id)
                            ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
                            ->first();

                        if ($existingInTa && $existingInTa->kelas_id !== $kelas->id) {
                            $existingInTa->update(['kelas_id' => $kelas->id]);
                        } else {
                            AnggotaKelas::firstOrCreate([
                                'kelas_id' => $kelas->id,
                                'santri_id' => $santri->id,
                            ]);
                        }

                        $imported++;
                    }
                    break;
                }
            });

            $reader->close();
            $this->importFile = null;

            Notification::make()
                ->title("Impor selesai: {$imported} santri masuk ke kelas {$kelas->nama}, {$skipped} baris dilewati.")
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
