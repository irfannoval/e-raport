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
        $this->periodeId = Periode::aktif()?->id ?? $this->periodeList->first()?->id;

        $first = $this->assignmentList->first();
        if ($first) {
            $this->assignmentId = $first->id;
            $this->loadGrid();
        }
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
        return Periode::with('tahunAjaran')->orderByDesc('is_aktif')->orderByDesc('id')->get();
    }

    public function updatedAssignmentId(): void
    {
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

        $ustadzId = Auth::user()?->ustadz?->id;
        $assignment = PengajarMapel::with('komponen.kelompokNilai')
            ->where('id', $this->assignmentId)
            ->where('ustadz_id', $ustadzId)
            ->first();

        if (! $assignment) {
            Notification::make()->title('Penugasan mengajar tidak valid.')->danger()->send();

            return;
        }

        $isAngka = $assignment->komponen->kelompokNilai?->jenis_isian === JenisIsian::Angka;

        if ($isAngka) {
            foreach ($this->rows as $row) {
                if ($row['is_final']) {
                    continue;
                }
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

        DB::transaction(function () use ($assignment, $isAngka, &$saved, &$skippedFinal): void {
            foreach ($this->rows as $row) {
                $rapor = Rapor::firstOrCreate(
                    ['anggota_kelas_id' => $row['anggota_id'], 'periode_id' => $this->periodeId],
                    ['status' => StatusRapor::Draf],
                );

                if ($rapor->isFinal()) {
                    $skippedFinal++;
                    continue;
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
