<?php

use App\Http\Controllers\PreviewDrafController;
use App\Http\Controllers\SpdDokumenController;
use App\Http\Controllers\SuratKeluarDokumenController;
use App\Http\Controllers\SuratTugasDokumenController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return redirect('/admin');
});

Route::middleware('auth')->group(function () {
    Route::get('/surat-keluar/{suratKeluar}/cetak', [SuratKeluarDokumenController::class, 'cetak'])
        ->name('surat-keluar.cetak');
    Route::get('/surat-keluar/{suratKeluar}/pdf', [SuratKeluarDokumenController::class, 'pdf'])
        ->name('surat-keluar.pdf');
    Route::get('/surat-keluar/{suratKeluar}/docx', [SuratKeluarDokumenController::class, 'docx'])
        ->name('surat-keluar.docx');

    Route::get('/spd/{peserta}/cetak', [SpdDokumenController::class, 'cetak'])
        ->name('spd.cetak');
    Route::get('/spd/{peserta}/pdf', [SpdDokumenController::class, 'pdf'])
        ->name('spd.pdf');
    Route::get('/spd/{peserta}/docx', [SpdDokumenController::class, 'docx'])
        ->name('spd.docx');

    Route::get('/surat-tugas/{suratTugas}/cetak', [SuratTugasDokumenController::class, 'cetak'])
        ->name('surat-tugas.cetak');
    Route::get('/surat-tugas/{suratTugas}/pdf', [SuratTugasDokumenController::class, 'pdf'])
        ->name('surat-tugas.pdf');
    Route::get('/surat-tugas/{suratTugas}/docx', [SuratTugasDokumenController::class, 'docx'])
        ->name('surat-tugas.docx');

    Route::get('/preview-draf/{key}', [PreviewDrafController::class, 'show'])
        ->name('preview.draf');

    Route::get('/uploads/{path}', function (string $path) {
        $clean = ltrim(str_replace('..', '', $path), '/');

        if (! Storage::disk('uploads')->exists($clean)) {
            abort(404);
        }

        return Storage::disk('uploads')->response($clean);
    })->where('path', '.*')->name('uploads.show');
});
