<?php

namespace App\Services;

use App\Enums\KeputusanKenaikan;
use App\Enums\StatusSantri;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use Illuminate\Support\Facades\DB;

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
                $anggota = AnggotaKelas::with(['santri', 'kelas'])->find($item['anggota_id']);
                if (! $anggota) {
                    continue;
                }

                if ($allowedKelasAsalId !== null && $anggota->kelas_id !== $allowedKelasAsalId) {
                    continue;
                }

                $keputusan = KeputusanKenaikan::tryFrom($item['keputusan']);
                if (! $keputusan) {
                    continue;
                }

                $anggota->update(['keputusan' => $keputusan]);
                $santri = $anggota->santri;

                if (in_array($keputusan, [KeputusanKenaikan::Naik, KeputusanKenaikan::Tinggal], true)) {
                    $targetKelasId = $item['kelas_tujuan_id'] ?? $defaultKelasTujuanId;
                    if ($targetKelasId) {
                        $targetKelas = Kelas::find($targetKelasId);
                        if ($targetKelas) {
                            // Pastikan satu santri hanya satu kelas pada tahun ajaran tujuan
                            AnggotaKelas::where('santri_id', $santri->id)
                                ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $targetKelas->tahun_ajaran_id))
                                ->where('kelas_id', '!=', $targetKelas->id)
                                ->delete();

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
