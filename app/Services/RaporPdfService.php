<?php

namespace App\Services;

use App\Enums\StatusRapor;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Komponen;
use App\Models\Periode;
use App\Models\ProfilLembaga;
use App\Models\Rapor;
use Mpdf\Mpdf;

class RaporPdfService
{
    public function __construct(
        protected RaporCalculatorService $calculator,
    ) {}

    public function renderPdfForAnggota(AnggotaKelas $anggotaKelas, bool $onlyFinal = false): string
    {
        $html = $this->buildHtmlForAnggota($anggotaKelas, $onlyFinal);
        $mpdf = $this->makeMpdf($anggotaKelas, $onlyFinal);
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    public function renderPdfForKelas(Kelas $kelas): string
    {
        $anggotaList = AnggotaKelas::with([
            'santri.waliSantri',
            'kelas.tahunAjaran',
            'kelas.waliKelas',
            'rapor.nilai.komponen.kelompokNilai',
            'rapor.periode',
        ])
            ->where('kelas_id', $kelas->id)
            ->orderBy('id')
            ->get();

        // Hitung peringkat sekali per kelas per periode lalu pakai ulang untuk semua santri
        $rankingCache = [];
        $periodes = Periode::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->orderBy('tanggal_mulai')
            ->orderBy('id')
            ->take(2)
            ->get();

        foreach ($periodes as $periode) {
            $rankingCache["{$kelas->id}:{$periode->id}"] = $this->calculator->hitungSemuaPeringkatKelas($kelas->id, $periode->id);
        }

        $mpdf = $this->makeMpdf(null);

        foreach ($anggotaList as $idx => $anggota) {
            if ($idx > 0) {
                $mpdf->AddPage();
            }

            $data = $this->prepareViewData($anggota, false, $rankingCache);
            $mpdf->SetWatermarkText($data['has_draf'] ? 'مسودة / DRAF' : '');
            $mpdf->showWatermarkText = $data['has_draf'];

            $html = view('pdf.rapor', $data)->render();
            $mpdf->WriteHTML($html);
        }

        return $mpdf->Output('', 'S');
    }

    public function buildHtmlForAnggota(AnggotaKelas $anggotaKelas, bool $onlyFinal = false): string
    {
        $data = $this->prepareViewData($anggotaKelas, $onlyFinal);

        return view('pdf.rapor', $data)->render();
    }

    /**
     * @param  array<string, array{total_santri: int, ranks: array<int, int|null>}>|null  $rankingCache
     */
    public function prepareViewData(AnggotaKelas $anggotaKelas, bool $onlyFinal = false, ?array $rankingCache = null): array
    {
        $anggotaKelas->loadMissing([
            'santri.waliSantri',
            'kelas.tahunAjaran',
            'kelas.waliKelas',
            'rapor.nilai.komponen.kelompokNilai',
            'rapor.periode',
        ]);

        $profil = ProfilLembaga::first();
        $tahunAjaran = $anggotaKelas->kelas->tahunAjaran;
        $periodes = Periode::where('tahun_ajaran_id', $tahunAjaran->id)
            ->orderBy('tanggal_mulai')
            ->orderBy('id')
            ->take(2)
            ->get();

        $periode1 = $periodes->get(0);
        $periode2 = $periodes->get(1);

        $rapor1 = $periode1
            ? $anggotaKelas->rapor->firstWhere('periode_id', $periode1->id)
            : null;
        $rapor2 = $periode2
            ? $anggotaKelas->rapor->firstWhere('periode_id', $periode2->id)
            : null;

        if ($onlyFinal) {
            if ($rapor1 && ! $rapor1->isFinal()) {
                $rapor1 = null;
            }
            if ($rapor2 && ! $rapor2->isFinal()) {
                $rapor2 = null;
            }
        }

        $komponenList = Komponen::with('kelompokNilai')
            ->untukTingkat($anggotaKelas->kelas->tingkat)
            ->get();

        $nilai1 = $rapor1 ? $rapor1->nilai->keyBy('komponen_id') : collect();
        $nilai2 = $rapor2 ? $rapor2->nilai->keyBy('komponen_id') : collect();

        $ringkasan1 = $rapor1 ? $this->calculator->hitungRingkasanRapor($rapor1) : null;
        $ringkasan2 = $rapor2 ? $this->calculator->hitungRingkasanRapor($rapor2) : null;

        $resolveRank = function (?Rapor $rapor) use ($rankingCache, $anggotaKelas): ?array {
            if (! $rapor) {
                return null;
            }

            $key = "{$anggotaKelas->kelas_id}:{$rapor->periode_id}";
            if ($rankingCache !== null && isset($rankingCache[$key])) {
                return [
                    'peringkat' => $rankingCache[$key]['ranks'][$rapor->id] ?? null,
                    'total_santri' => $rankingCache[$key]['total_santri'],
                ];
            }

            return $this->calculator->hitungPeringkatKelas($rapor);
        };

        $rank1 = $resolveRank($rapor1);
        $rank2 = $resolveRank($rapor2);

        $hasDraf = ! $onlyFinal && (
            ($rapor1 && $rapor1->status !== StatusRapor::Final)
            || ($rapor2 && $rapor2->status !== StatusRapor::Final)
            || (! $rapor1 && ! $rapor2)
        );

        $logoPath = null;
        if ($profil?->logo && file_exists(storage_path('app/public/' . $profil->logo))) {
            $logoPath = storage_path('app/public/' . $profil->logo);
        }

        $kelasTujuan = null;
        if ($anggotaKelas->keputusan?->value === 'naik') {
            $nextAnggota = AnggotaKelas::with('kelas')
                ->where('santri_id', $anggotaKelas->santri_id)
                ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', '>', $tahunAjaran->id))
                ->orderBy('id')
                ->first();
            $kelasTujuan = $nextAnggota?->kelas;
        }

        return [
            'profil' => $profil,
            'logo_path' => $logoPath,
            'anggota' => $anggotaKelas,
            'santri' => $anggotaKelas->santri,
            'kelas' => $anggotaKelas->kelas,
            'kelas_tujuan' => $kelasTujuan,
            'tahun_ajaran' => $tahunAjaran,
            'periode1' => $periode1,
            'periode2' => $periode2,
            'rapor1' => $rapor1,
            'rapor2' => $rapor2,
            'komponen_list' => $komponenList,
            'nilai1' => $nilai1,
            'nilai2' => $nilai2,
            'ringkasan1' => $ringkasan1,
            'ringkasan2' => $ringkasan2,
            'rank1' => $rank1,
            'rank2' => $rank2,
            'has_draf' => $hasDraf,
        ];
    }

    protected function makeMpdf(?AnggotaKelas $anggotaKelas, bool $onlyFinal = false): Mpdf
    {
        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'P',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 10,
            'default_font' => 'xbriyaz',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'tempDir' => $tempDir,
        ]);

        $mpdf->SetDirectionality('rtl');

        if ($anggotaKelas) {
            $data = $this->prepareViewData($anggotaKelas, $onlyFinal);
            if ($data['has_draf']) {
                $mpdf->SetWatermarkText('مسودة / DRAF');
                $mpdf->showWatermarkText = true;
                $mpdf->watermarkTextAlpha = 0.08;
            }
        } else {
            $mpdf->watermarkTextAlpha = 0.08;
        }

        return $mpdf;
    }
}
