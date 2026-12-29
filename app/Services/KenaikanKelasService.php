<?php

namespace App\Services;

use App\Enums\KeputusanKenaikan;
use App\Enums\StatusRapor;
use App\Enums\StatusSantri;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\Periode;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KenaikanKelasService
{
    /**
     * Order academic years chronologically by earliest periode tanggal_mulai,
     * falling back to the starting year extracted from nama (e.g. "2026/2027" -> 2026).
     * Never orders by ID.
     *
     * @return Collection<int, TahunAjaran>
     */
    public function getOrderedTahunAjaran(): Collection
    {
        $list = TahunAjaran::with(['periode' => fn ($q) => $q->orderBy('tanggal_mulai')])->get();

        return $list->sort(function (TahunAjaran $a, TahunAjaran $b): int {
            $keyA = $this->tahunAjaranSortKey($a);
            $keyB = $this->tahunAjaranSortKey($b);

            if ($keyA['year'] !== $keyB['year']) {
                return $keyA['year'] <=> $keyB['year'];
            }

            if ($keyA['date'] !== $keyB['date']) {
                return strcmp($keyA['date'], $keyB['date']);
            }

            return strcmp($a->nama, $b->nama);
        })->values();
    }

    /**
     * @return array{year: int, date: string}
     */
    protected function tahunAjaranSortKey(TahunAjaran $ta): array
    {
        $earliestDate = $ta->periode
            ->whereNotNull('tanggal_mulai')
            ->sortBy('tanggal_mulai')
            ->first()?->tanggal_mulai?->format('Y-m-d');

        if ($earliestDate !== null) {
            return [
                'year' => (int) substr($earliestDate, 0, 4),
                'date' => $earliestDate,
            ];
        }

        if (preg_match('/(\d{4})/', $ta->nama, $matches)) {
            return [
                'year' => (int) $matches[1],
                'date' => $matches[1] . '-99-99',
            ];
        }

        return [
            'year' => PHP_INT_MAX,
            'date' => '9999-99-99',
        ];
    }

    public function getNextTahunAjaran(TahunAjaran $asal): ?TahunAjaran
    {
        $ordered = $this->getOrderedTahunAjaran();
        $index = $ordered->search(fn (TahunAjaran $ta) => $ta->id === $asal->id);

        if ($index === false) {
            return null;
        }

        return $ordered->get($index + 1);
    }

    /**
     * @return Collection<int, Kelas>
     */
    public function getKelasTujuanOptionsFor(Kelas $kelasAsal): Collection
    {
        $kelasAsal->loadMissing('tahunAjaran');
        $nextTa = $this->getNextTahunAjaran($kelasAsal->tahunAjaran);

        if (! $nextTa) {
            return collect();
        }

        return Kelas::with('tahunAjaran')
            ->where('tahun_ajaran_id', $nextTa->id)
            ->orderBy('nama')
            ->get();
    }

    /**
     * @param  array<int, array{anggota_id: int, keputusan: string, kelas_tujuan_id?: int|null}>  $items
     * @return array{naik: int, tinggal: int, lulus: int, keluar: int}
     */
    public function proses(array $items, ?int $defaultKelasTujuanId = null, ?int $allowedKelasAsalId = null): array
    {
        $summary = ['naik' => 0, 'tinggal' => 0, 'lulus' => 0, 'keluar' => 0];

        DB::transaction(function () use ($items, $defaultKelasTujuanId, $allowedKelasAsalId, &$summary): void {
            foreach ($items as $item) {
                $anggota = AnggotaKelas::with(['santri', 'kelas.tahunAjaran', 'rapor'])->find($item['anggota_id']);
                if (! $anggota) {
                    continue;
                }

                if ($allowedKelasAsalId !== null && $anggota->kelas_id !== $allowedKelasAsalId) {
                    throw new RuntimeException('Ditemukan santri yang tidak terdaftar pada kelas ini.');
                }

                $keputusan = KeputusanKenaikan::tryFrom($item['keputusan']);
                if (! $keputusan) {
                    continue;
                }

                $periodes = Periode::where('tahun_ajaran_id', $anggota->kelas->tahun_ajaran_id)
                    ->orderBy('tanggal_mulai')
                    ->orderBy('id')
                    ->get();

                $semester2 = $periodes->get(1);
                if (! $semester2) {
                    throw new RuntimeException('Kenaikan kelas hanya dapat diproses setelah periode Semester 2 tersedia dan rapornya Final.');
                }

                $raporS2Final = $anggota->rapor
                    ->first(fn ($r) => $r->periode_id === $semester2->id && $r->status === StatusRapor::Final);

                if (! $raporS2Final) {
                    throw new RuntimeException("Kenaikan kelas ditolak: rapor Semester 2 untuk {$anggota->santri->nama} belum Final.");
                }

                $santri = $anggota->santri;

                if (in_array($keputusan, [KeputusanKenaikan::Naik, KeputusanKenaikan::Tinggal], true)) {
                    $nextTa = $this->getNextTahunAjaran($anggota->kelas->tahunAjaran);
                    if (! $nextTa) {
                        throw new RuntimeException("Tahun ajaran berikutnya setelah {$anggota->kelas->tahunAjaran->nama} belum tersedia. Buat tahun ajaran berikutnya terlebih dahulu.");
                    }

                    if ($keputusan === KeputusanKenaikan::Tinggal) {
                        $targetKelas = Kelas::with('tahunAjaran')
                            ->where('tahun_ajaran_id', $nextTa->id)
                            ->where('tingkat', $anggota->kelas->tingkat)
                            ->orderByRaw('CASE WHEN nama = ? THEN 0 ELSE 1 END', [$anggota->kelas->nama])
                            ->orderBy('nama')
                            ->first();

                        if (! $targetKelas) {
                            throw new RuntimeException("Kelas tinggal untuk {$santri->nama} dengan tingkat {$anggota->kelas->tingkat} pada tahun ajaran {$nextTa->nama} belum tersedia.");
                        }
                    } else {
                        $targetKelasId = $item['kelas_tujuan_id'] ?? $defaultKelasTujuanId;
                        if (! $targetKelasId) {
                            throw new RuntimeException("Keputusan {$keputusan->label()} untuk {$santri->nama} wajib memilih kelas tujuan.");
                        }

                        $targetKelas = Kelas::with('tahunAjaran')->find($targetKelasId);
                        if (! $targetKelas) {
                            throw new RuntimeException("Kelas tujuan tidak ditemukan untuk {$santri->nama}.");
                        }

                        if ($targetKelas->tahun_ajaran_id !== $nextTa->id) {
                            throw new RuntimeException("Kelas tujuan untuk {$santri->nama} harus berada di tahun ajaran berikutnya ({$nextTa->nama}), bukan {$targetKelas->tahunAjaran->nama}.");
                        }
                    }

                    $existingTargetTa = AnggotaKelas::with('kelas')
                        ->where('santri_id', $santri->id)
                        ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $nextTa->id))
                        ->where('kelas_id', '!=', $targetKelas->id)
                        ->get();

                    foreach ($existingTargetTa as $existingRow) {
                        if ($existingRow->hasFinalRaporPeriodeBerjalan()) {
                            throw new RuntimeException("Santri {$santri->nama} tidak dapat dipindahkan karena rapor di kelas {$existingRow->kelas->nama} sudah Final.");
                        }

                        $hasNilai = Nilai::whereHas('rapor', fn ($q) => $q->where('anggota_kelas_id', $existingRow->id))->exists();
                        if ($hasNilai) {
                            throw new RuntimeException("Santri {$santri->nama} sudah terdaftar di kelas {$existingRow->kelas->nama} pada tahun ajaran {$nextTa->nama} dan sudah memiliki nilai. Proses dibatalkan.");
                        }

                        $existingRow->deleteWithDraftRapor();
                    }

                    $anggota->update(['keputusan' => $keputusan]);

                    AnggotaKelas::firstOrCreate([
                        'kelas_id' => $targetKelas->id,
                        'santri_id' => $santri->id,
                    ]);
                    $santri->update(['status' => StatusSantri::Aktif]);
                } elseif ($keputusan === KeputusanKenaikan::Lulus) {
                    $anggota->update(['keputusan' => $keputusan]);
                    $santri->update(['status' => StatusSantri::Lulus]);
                } elseif ($keputusan === KeputusanKenaikan::Keluar) {
                    $anggota->update(['keputusan' => $keputusan]);
                    $santri->update(['status' => StatusSantri::Keluar]);
                }

                $summary[$keputusan->value]++;
            }
        });

        return $summary;
    }
}
