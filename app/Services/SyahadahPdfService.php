<?php

namespace App\Services;

use App\Models\ProfilLembaga;
use App\Models\Syahadah;
use Mpdf\Mpdf;

class SyahadahPdfService
{
    public function renderPdf(Syahadah $syahadah): string
    {
        $syahadah->loadMissing(['santri.waliSantri']);
        $profil = ProfilLembaga::first();

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $logoPath = null;
        if ($profil?->logo && file_exists(storage_path('app/public/' . $profil->logo))) {
            $logoPath = storage_path('app/public/' . $profil->logo);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => 'L',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'default_font' => 'xbriyaz',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'tempDir' => $tempDir,
        ]);

        $mpdf->SetDirectionality('rtl');
        $html = view('pdf.syahadah', [
            'syahadah' => $syahadah,
            'santri' => $syahadah->santri,
            'profil' => $profil,
            'logo_path' => $logoPath,
        ])->render();

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
