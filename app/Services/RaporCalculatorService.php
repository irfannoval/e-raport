<?php

namespace App\Services;

use App\Enums\JenisIsian;
use App\Models\AnggotaKelas;
use App\Models\Komponen;
use App\Models\ProfilLembaga;
use App\Models\Rapor;
use App\Models\SkalaPredikat;
use Illuminate\Support\Collection;

class RaporCalculatorService
{
    public function hitungRingkasanRapor(Rapor $rapor): array
    {
        $rapor->loadMissing([
            'nilai.komponen.kelompokNilai',
            'anggotaKelas.kelas',
        ]);

        $tingkat = $rapor->anggotaKelas?->kelas?->tingkat ?? '';
        $komponenAngkaIds = Komponen::untukTingkat($tingkat)
            ->whereHas('kelompokNilai', fn ($q) => $q->where('jenis_isian', JenisIsian::Angka))
            ->pluck('id')
            ->all();

        $nilaiAngka = $rapor->nilai->filter(function ($n) use ($komponenAngkaIds) {
            return in_array($n->komponen_id, $komponenAngkaIds, true);
        });

        $jumlahHarian = 0.0;
        $jumlahUjian = 0.0;
        $jumlahRata = 0.0;
        $countHarian = 0;
        $countUjian = 0;
        $countRata = 0;

        foreach ($nilaiAngka as $n) {
            if ($n->nilai_harian !== null) {
                $jumlahHarian += (float) $n->nilai_harian;
                $countHarian++;
            }
            if ($n->nilai_ujian !== null) {
                $jumlahUjian += (float) $n->nilai_ujian;
                $countUjian++;
            }
            $rata = $n->rataRata();
            if ($rata !== null) {
                $jumlahRata += $rata;
                $countRata++;
            }
        }

        $rataHarian = $countHarian > 0 ? round($jumlahHarian / $countHarian, 2) : null;
        $rataUjian = $countUjian > 0 ? round($jumlahUjian / $countUjian, 2) : null;
        $rataAkhir = $countRata > 0 ? round($jumlahRata / $countRata, 2) : null;

        return [
            'jumlah_harian' => round($jumlahHarian, 1),
            'jumlah_ujian' => round($jumlahUjian, 1),
            'jumlah_rata' => round($jumlahRata, 1),
            'rata_harian' => $rataHarian,
            'rata_ujian' => $rataUjian,
            'rata_akhir' => $rataAkhir,
            'jumlah_mapel_terisi' => $countRata,
            'predikat' => $rataAkhir !== null ? $this->tentukanPredikat($rataAkhir) : null,
        ];
    }

    /**
     * Compute rankings for all rapors in a given class & period once.
     *
     * @return array{total_santri: int, ranks: array<int, int|null>}
     */
    public function hitungSemuaPeringkatKelas(int $kelasId, int $periodeId): array
    {
        $raporKelas = Rapor::with(['nilai.komponen.kelompokNilai', 'anggotaKelas.kelas'])
            ->where('periode_id', $periodeId)
            ->whereHas('anggotaKelas', fn ($q) => $q->where('kelas_id', $kelasId))
            ->get();

        $totalSantri = AnggotaKelas::where('kelas_id', $kelasId)->count();

        $scores = $raporKelas->map(function (Rapor $r) {
            $ringkasan = $this->hitungRingkasanRapor($r);

            return [
                'rapor_id' => $r->id,
                'rata_akhir' => $ringkasan['rata_akhir'] ?? -1,
                'jumlah_rata' => $ringkasan['jumlah_rata'] ?? -1,
            ];
        })->sort(function ($a, $b) {
            if ($b['rata_akhir'] <=> $a['rata_akhir']) {
                return $b['rata_akhir'] <=> $a['rata_akhir'];
            }

            return $b['jumlah_rata'] <=> $a['jumlah_rata'];
        })->values();

        $ranks = [];
        $prevScore = null;
        $currentRank = 0;

        foreach ($scores as $idx => $item) {
            if ($item['rata_akhir'] < 0) {
                $ranks[$item['rapor_id']] = null;
                continue;
            }
            if ($prevScore === null || $item['rata_akhir'] !== $prevScore['rata_akhir'] || $item['jumlah_rata'] !== $prevScore['jumlah_rata']) {
                $currentRank = $idx + 1;
            }
            $prevScore = $item;
            $ranks[$item['rapor_id']] = $currentRank;
        }

        return [
            'total_santri' => $totalSantri,
            'ranks' => $ranks,
        ];
    }

    public function hitungPeringkatKelas(Rapor $rapor): array
    {
        $kelasId = $rapor->anggotaKelas?->kelas_id;
        $periodeId = $rapor->periode_id;

        if (! $kelasId || ! $periodeId) {
            return ['peringkat' => null, 'total_santri' => 0];
        }

        $table = $this->hitungSemuaPeringkatKelas($kelasId, $periodeId);

        return [
            'peringkat' => $table['ranks'][$rapor->id] ?? null,
            'total_santri' => $table['total_santri'],
        ];
    }

    public function tentukanPredikat(float $nilai): ?array
    {
        $profilId = ProfilLembaga::value('id');
        if (! $profilId) {
            return null;
        }

        /** @var Collection<int, SkalaPredikat> $skala */
        $skala = SkalaPredikat::where('profil_lembaga_id', $profilId)
            ->orderByDesc('nilai_minimal')
            ->get();

        foreach ($skala as $item) {
            if ($nilai >= (float) $item->nilai_minimal) {
                return [
                    'predikat' => $item->predikat,
                    'arti' => $item->arti,
                ];
            }
        }

        return null;
    }

    public function hitungKelengkapan(Rapor $rapor): array
    {
        $rapor->loadMissing(['nilai', 'anggotaKelas.kelas']);
        $tingkat = $rapor->anggotaKelas?->kelas?->tingkat ?? '';
        $komponenList = Komponen::with('kelompokNilai')->untukTingkat($tingkat)->get();

        $total = $komponenList->count();
        if ($total === 0) {
            return ['terisi' => 0, 'total' => 0, 'persen' => 100, 'kosong' => []];
        }

        $nilaiByKomponen = $rapor->nilai->keyBy('komponen_id');
        $kosong = [];
        $terisi = 0;

        foreach ($komponenList as $komponen) {
            $n = $nilaiByKomponen->get($komponen->id);
            $isAngka = $komponen->kelompokNilai?->jenis_isian === JenisIsian::Angka;

            if ($isAngka) {
                $lengkap = $n && $n->nilai_harian !== null && $n->nilai_ujian !== null;
            } else {
                $lengkap = $n && filled($n->huruf);
            }

            if ($lengkap) {
                $terisi++;
            } else {
                $kosong[] = $komponen->nama;
            }
        }

        return [
            'terisi' => $terisi,
            'total' => $total,
            'persen' => (int) round(($terisi / $total) * 100),
            'kosong' => $kosong,
        ];
    }
}
