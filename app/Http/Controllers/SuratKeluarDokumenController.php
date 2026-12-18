<?php

namespace App\Http\Controllers;

use App\Models\SuratKeluar;
use App\Services\SuratKeluarDocxService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SuratKeluarDokumenController extends Controller
{
    public function cetak(SuratKeluar $suratKeluar): View
    {
        return view('surat-keluar.cetak', [
            'surat' => $suratKeluar,
        ]);
    }

    public function pdf(SuratKeluar $suratKeluar): Response
    {
        $safeNomor = preg_replace('/[^A-Za-z0-9._-]+/', '_', $suratKeluar->nomor_lengkap);

        return Pdf::loadView('surat-keluar.pdf', [
            'surat' => $suratKeluar,
        ])->setPaper('a4')->download("Surat_{$safeNomor}.pdf");
    }

    public function docx(SuratKeluar $suratKeluar, SuratKeluarDocxService $service): BinaryFileResponse
    {
        $path = $service->generate($suratKeluar);
        $safeNomor = preg_replace('/[^A-Za-z0-9._-]+/', '_', $suratKeluar->nomor_lengkap);

        return response()
            ->download($path, "Surat_{$safeNomor}.docx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])
            ->deleteFileAfterSend(true);
    }
}
