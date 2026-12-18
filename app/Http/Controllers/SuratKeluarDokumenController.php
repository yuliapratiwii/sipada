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
        $safeNomor = str_replace(['/', '\\'], '-', $suratKeluar->nomor_lengkap);

        return Pdf::loadView('surat-keluar.pdf', [
            'surat' => $suratKeluar,
        ])->setPaper('a4')->download("Surat {$safeNomor}.pdf");
    }

    public function docx(SuratKeluar $suratKeluar, SuratKeluarDocxService $service): BinaryFileResponse
    {
        $path = $service->generate($suratKeluar);
        $safeNomor = str_replace(['/', '\\'], '-', $suratKeluar->nomor_lengkap);

        return response()
            ->download($path, "Surat {$safeNomor}.docx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])
            ->deleteFileAfterSend(true);
    }
}
