<?php

use App\Http\Controllers\SpdDokumenController;
use App\Http\Controllers\SuratKeluarDokumenController;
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

    Route::get('/uploads/{path}', function (string $path) {
        $clean = ltrim(str_replace('..', '', $path), '/');

        if (! Storage::disk('uploads')->exists($clean)) {
            abort(404);
        }

        return Storage::disk('uploads')->response($clean);
    })->where('path', '.*')->name('uploads.show');
});
