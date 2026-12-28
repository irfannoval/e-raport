<?php

namespace App\Services;

use App\Enums\KeputusanKenaikan;
use App\Enums\StatusRapor;
use App\Enums\StatusSantri;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Periode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KenaikanKelasService
{
    /**
     * @param  array<int, array{anggota_id: int, keputusan: string, kelas_tujuan_id?: int|null}>  $items
     * @return array{naik: int, tinggal: int, lulus: int, keluar: int}
     */
    public function proses(array $items, ?int $defaultKelasTujuanId = null, ?int $allowedKelasAsalId = null): array
    {
        $summary = ['naik' => 0, 'tinggal' => 0, 'lulus' => 0, 'keluar' => 0];

        DB::transaction(function () use ($items, $defaultKelasTujuanId, $allowedKelasAsalId, &$summary): void {
            foreach ($items as $item) {
                $anggota = AnggotaKelas::with(['santri', 'kelas', 'rapor'])->find($item['anggota_id']);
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

                $anggota->update(['keputusan' => $keputusan]);
                $santri = $anggota->santri;

                if ($keputusan === KeputusanKenaikan::Naik) {
                    $targetKelasId = $item['kelas_tujuan_id'] ?? $defaultKelasTujuanId;
                    if (! $targetKelasId) {
                        throw new RuntimeException("Keputusan Naik Kelas untuk {$santri->nama} wajib memilih kelas tujuan.");
                    }

                    $targetKelas = Kelas::find($targetKelasId);
                    if (! $targetKelas) {
                        throw new RuntimeException("Kelas tujuan tidak ditemukan untuk {$santri->nama}.");
                    }

                    $existingTargetTa = AnggotaKelas::where('santri_id', $santri->id)
                        ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $targetKelas->tahun_ajaran_id))
                        ->where('kelas_id', '!=', $targetKelas->id)
                        ->get();

                    foreach ($existingTargetTa as $existingRow) {
                        if ($existingRow->hasFinalRaporPeriodeBerjalan()) {
                            throw new RuntimeException("Santri {$santri->nama} tidak dapat dipindahkan karena rapor periode berjalan sudah Final.");
                        }
                        $existingRow->deleteWithDraftRapor();
                    }

                    AnggotaKelas::firstOrCreate([
                        'kelas_id' => $targetKelas->id,
                        'santri_id' => $santri->id,
                    ]);
                    $santri->update(['status' => StatusSantri::Aktif]);
                } elseif ($keputusan === KeputusanKenaikan::Tinggal) {
                    $targetKelasId = $item['kelas_tujuan_id'] ?? $defaultKelasTujuanId;
                    if ($targetKelasId) {
                        $targetKelas = Kelas::find($targetKelasId);
                        if ($targetKelas) {
                            $existingTargetTa = AnggotaKelas::where('santri_id', $santri->id)
                                ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $targetKelas->tahun_ajaran_id))
                                ->where('kelas_id', '!=', $targetKelas->id)
                                ->get();

                            foreach ($existingTargetTa as $existingRow) {
                                if ($existingRow->hasFinalRaporPeriodeBerjalan()) {
                                    throw new RuntimeException("Santri {$santri->nama} tidak dapat dipindahkan karena rapor periode berjalan sudah Final.");
                                }
                                $existingRow->deleteWithDraftRapor();
                            }

                            AnggotaKelas::firstOrCreate([
                                'kelas_id' => $targetKelas->id,
                                'santri_id' => $santri->id,
                            ]);
                        }
                    }
                    $santri->update(['status' => StatusSantri::Aktif]);
                } elseif ($keputusan === KeputusanKenaikan::Lulus) {
                    $santri->update(['status' => StatusSantri::Lulus]);
                } elseif ($keputusan === KeputusanKenaikan::Keluar) {
                    $santri->update(['status' => StatusSantri::Keluar]);
                }

                $summary[$keputusan->value]++;
            }
        });

        return $summary;
    }
}
