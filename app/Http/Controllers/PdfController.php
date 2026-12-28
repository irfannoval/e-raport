<?php

namespace App\Http\Controllers;

use App\Enums\StatusRapor;
use App\Enums\UserRole;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Syahadah;
use App\Services\RaporPdfService;
use App\Services\SyahadahPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class PdfController extends Controller
{
    public function raporAnggota(AnggotaKelas $anggotaKelas, RaporPdfService $pdfService): Response
    {
        $user = Auth::user();
        abort_unless($user && $user->is_active, 403);

        $anggotaKelas->loadMissing(['santri', 'kelas', 'rapor']);

        $onlyFinal = false;

        if ($user->role === UserRole::Ustadz) {
            abort_unless(
                $user->ustadz?->canAccessWaliKelasFeatures()
                    && $anggotaKelas->kelas->wali_kelas_id === $user->ustadz?->id,
                403
            );
        } elseif ($user->role === UserRole::Wali) {
            abort_unless($anggotaKelas->santri->wali_santri_id === $user->waliSantri?->id, 403);
            abort_unless($anggotaKelas->rapor->contains(fn ($r) => $r->status === StatusRapor::Final), 403, 'Rapor belum final.');
            $onlyFinal = true;
        }

        $pdf = $pdfService->renderPdfForAnggota($anggotaKelas, $onlyFinal);
        $filename = 'rapor-' . str($anggotaKelas->santri->no_induk)->slug() . '.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    public function raporKelas(Kelas $kelas, RaporPdfService $pdfService): Response
    {
        $user = Auth::user();
        abort_unless($user && $user->is_active, 403);

        if ($user->role === UserRole::Ustadz) {
            abort_unless(
                $user->ustadz?->canAccessWaliKelasFeatures()
                    && $kelas->wali_kelas_id === $user->ustadz?->id,
                403
            );
        } else {
            abort_unless($user->role === UserRole::Admin, 403);
        }

        $pdf = $pdfService->renderPdfForKelas($kelas);
        $filename = 'rapor-kelas-' . str($kelas->nama)->slug() . '.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    public function syahadah(Syahadah $syahadah, SyahadahPdfService $pdfService): Response
    {
        $user = Auth::user();
        abort_unless($user && $user->is_active && $user->role === UserRole::Admin, 403);

        $pdf = $pdfService->renderPdf($syahadah);
        $filename = 'syahadah-' . str($syahadah->santri->no_induk)->slug() . '.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }
}
