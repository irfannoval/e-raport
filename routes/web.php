<?php

use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->to(Auth::user()->role->panelPath());
    }

    return redirect()->to('/admin/login');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/pdf/rapor/anggota/{anggotaKelas}', [PdfController::class, 'raporAnggota'])->name('pdf.rapor.anggota');
    Route::get('/pdf/rapor/kelas/{kelas}', [PdfController::class, 'raporKelas'])->name('pdf.rapor.kelas');
    Route::get('/pdf/syahadah/{syahadah}', [PdfController::class, 'syahadah'])->name('pdf.syahadah');
});
