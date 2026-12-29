<?php

namespace App\Filament\Ustadz\Pages;

use App\Enums\JenisIsian;
use App\Enums\StatusRapor;
use App\Models\AnggotaKelas;
use App\Models\Nilai;
use App\Models\PengajarMapel;
use App\Models\Periode;
use App\Models\Rapor;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InputNilaiMapelPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'Input Nilai Mapel';

    protected static ?string $title = 'Input Nilai Mata Pelajaran (Pengajar)';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.ustadz.pages.input-nilai-mapel-page';

    public static function canAccess(): bool
    {
        $ustadz = Auth::user()?->ustadz;

        return $ustadz !== null && $ustadz->canAccessPengajarFeatures();
    }

    public ?int $assignmentId = null;

    public ?int $periodeId = null;

    /** @var array<int, array{anggota_id: int, no_induk: string, nama: string, nilai_harian: mixed, nilai_ujian: mixed, huruf: string, is_final: bool}> */
    public array $rows = [];

    public function mount(): void
    {
        $first = $this->assignmentList->first();
        if ($first) {
            $this->assignmentId = $first->id;
            $this->syncPeriodeForAssignment($first);
            $this->loadGrid();
        }
    }

    protected function syncPeriodeForAssignment(?PengajarMapel $assignment): void
    {
        if (! $assignment) {
            $this->periodeId = null;

            return;
        }

        $taId = $assignment->kelas?->tahun_ajaran_id;
        if (! $taId) {
            $this->periodeId = null;

            return;
        }

        if ($this->periodeId && Periode::where('id', $this->periodeId)->where('tahun_ajaran_id', $taId)->exists()) {
            return;
        }

        $this->periodeId = Periode::where('tahun_ajaran_id', $taId)
            ->orderByDesc('is_aktif')
            ->orderBy('tanggal_mulai')
            ->orderBy('id')
            ->value('id');
    }

    public function getSelectedAssignmentProperty(): ?PengajarMapel
    {
        if (! $this->assignmentId) {
            return null;
        }

        $ustadzId = Auth::user()?->ustadz?->id;
        if (! $ustadzId) {
            return null;
        }

        return PengajarMapel::with(['kelas.tahunAjaran', 'komponen.kelompokNilai'])
            ->where('id', $this->assignmentId)
            ->where('ustadz_id', $ustadzId)
            ->first();
    }

    public function getAssignmentListProperty()
    {
        $ustadzId = Auth::user()?->ustadz?->id;
        if (! $ustadzId) {
            return collect();
        }

        return PengajarMapel::with(['kelas.tahunAjaran', 'komponen.kelompokNilai'])
            ->where('ustadz_id', $ustadzId)
            ->orderByDesc('kelas_id')
            ->get();
    }

    public function getPeriodeListProperty()
    {
        $taId = $this->selectedAssignment?->kelas?->tahun_ajaran_id;
        if (! $taId) {
            return collect();
        }

        return Periode::with('tahunAjaran')
            ->where('tahun_ajaran_id', $taId)
            ->orderByDesc('is_aktif')
            ->orderBy('tanggal_mulai')
            ->orderBy('id')
            ->get();
    }

    public function updatedAssignmentId(): void
    {
        $this->syncPeriodeForAssignment($this->selectedAssignment);
        $this->loadGrid();
    }

    public function updatedPeriodeId(): void
    {
        $this->loadGrid();
    }

    public function loadGrid(): void
    {
        $this->rows = [];

        if (! $this->assignmentId || ! $this->periodeId) {
            return;
        }

        $assignment = $this->selectedAssignment;

        if (! $assignment) {
            return;
        }

        $periodeValid = Periode::where('id', $this->periodeId)
            ->where('tahun_ajaran_id', $assignment->kelas->tahun_ajaran_id)
            ->exists();

        if (! $periodeValid) {
            return;
        }

        $anggotaList = AnggotaKelas::with('santri')
            ->where('kelas_id', $assignment->kelas_id)
            ->orderBy('id')
            ->get();

        $raporMap = Rapor::with(['nilai' => fn ($q) => $q->where('komponen_id', $assignment->komponen_id)])
            ->where('periode_id', $this->periodeId)
            ->whereIn('anggota_kelas_id', $anggotaList->pluck('id'))
            ->get()
            ->keyBy('anggota_kelas_id');

        foreach ($anggotaList as $anggota) {
            $rapor = $raporMap->get($anggota->id);
            $nilai = $rapor?->nilai->first();

            $this->rows[] = [
                'anggota_id' => $anggota->id,
                'no_induk' => $anggota->santri->no_induk,
                'nama' => $anggota->santri->nama,
                'nilai_harian' => $nilai?->nilai_harian !== null ? (float) $nilai->nilai_harian : null,
                'nilai_ujian' => $nilai?->nilai_ujian !== null ? (float) $nilai->nilai_ujian : null,
                'huruf' => $nilai?->huruf ?? '',
                'is_final' => $rapor?->isFinal() ?? false,
            ];
        }
    }

    public function save(): void
    {
        if (! $this->assignmentId || ! $this->periodeId) {
            return;
        }

        $ustadz = Auth::user()?->ustadz;
        if (! $ustadz || ! $ustadz->canAccessPengajarFeatures()) {
            Notification::make()->title('Anda tidak memiliki akses pengajar mapel.')->danger()->send();

            return;
        }

        $assignment = PengajarMapel::with(['kelas', 'komponen.kelompokNilai'])
            ->where('id', $this->assignmentId)
            ->where('ustadz_id', $ustadz->id)
            ->first();

        if (! $assignment) {
            Notification::make()->title('Penugasan mengajar tidak valid.')->danger()->send();

            return;
        }

        $periode = Periode::find($this->periodeId);
        if (! $periode) {
            Notification::make()->title('Periode tidak valid.')->danger()->send();

            return;
        }

        if ($periode->tahun_ajaran_id !== $assignment->kelas->tahun_ajaran_id) {
            Notification::make()->title('Periode tidak sesuai dengan tahun ajaran kelas yang dipilih.')->danger()->send();

            return;
        }

        $validAnggotaIds = AnggotaKelas::where('kelas_id', $assignment->kelas_id)
            ->pluck('id')
            ->all();

        $isAngka = $assignment->komponen->kelompokNilai?->jenis_isian === JenisIsian::Angka;

        foreach ($this->rows as $row) {
            $anggotaId = isset($row['anggota_id']) ? (int) $row['anggota_id'] : 0;
            if (! in_array($anggotaId, $validAnggotaIds, true)) {
                Notification::make()
                    ->title('Ditemukan santri yang tidak terdaftar pada kelas ini.')
                    ->danger()
                    ->send();

                return;
            }

            if ($isAngka) {
                foreach (['nilai_harian', 'nilai_ujian'] as $field) {
                    $val = $row[$field] ?? null;
                    if ($val !== null && $val !== '') {
                        $num = (float) $val;
                        if ($num < 1 || $num > 10) {
                            Notification::make()
                                ->title("Nilai {$row['nama']} harus di antara 1 sampai 10.")
                                ->danger()
                                ->send();

                            return;
                        }
                    }
                }
            }
        }

        $saved = 0;
        $skippedFinal = 0;

        DB::transaction(function () use ($assignment, $periode, $validAnggotaIds, $isAngka, &$saved, &$skippedFinal): void {
            foreach ($this->rows as $row) {
                $anggotaId = (int) $row['anggota_id'];
                if (! in_array($anggotaId, $validAnggotaIds, true)) {
                    continue;
                }

                $rapor = Rapor::where('anggota_kelas_id', $anggotaId)
                    ->where('periode_id', $periode->id)
                    ->lockForUpdate()
                    ->first();

                if ($rapor && $rapor->isFinal()) {
                    $skippedFinal++;
                    continue;
                }

                if (! $rapor) {
                    $rapor = Rapor::create([
                        'anggota_kelas_id' => $anggotaId,
                        'periode_id' => $periode->id,
                        'status' => StatusRapor::Draf,
                    ]);
                }

                Nilai::updateOrCreate(
                    ['rapor_id' => $rapor->id, 'komponen_id' => $assignment->komponen_id],
                    [
                        'nilai_harian' => $isAngka && ($row['nilai_harian'] ?? '') !== '' ? $row['nilai_harian'] : null,
                        'nilai_ujian' => $isAngka && ($row['nilai_ujian'] ?? '') !== '' ? $row['nilai_ujian'] : null,
                        'huruf' => ! $isAngka ? ($row['huruf'] ?: null) : null,
                    ]
                );
                $saved++;
            }
        });

        $this->loadGrid();

        $msg = "Nilai {$assignment->komponen->nama} tersimpan untuk {$saved} santri.";
        if ($skippedFinal > 0) {
            $msg .= " ({$skippedFinal} rapor sudah Final dilewati.)";
        }

        Notification::make()->title($msg)->success()->send();
    }
}
