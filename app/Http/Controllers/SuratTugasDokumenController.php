<?php

namespace App\Http\Controllers;

use App\Models\SuratTugas;
use App\Services\SuratTugasDocxService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SuratTugasDokumenController extends Controller
{
    public function cetak(SuratTugas $suratTugas): View
    {
        return view('surat-tugas.cetak', SuratTugasDocxService::prepareData($suratTugas));
    }

    public function pdf(SuratTugas $suratTugas): Response
    {
        $data = SuratTugasDocxService::prepareData($suratTugas);
        $safeNomor = str_replace(['/', '\\'], '-', (string) ($data['nomorSurat'] !== '-' ? $data['nomorSurat'] : $suratTugas->id));

        return Pdf::loadView('surat-tugas.pdf', $data)->setPaper('a4')->download("Surat Tugas {$safeNomor}.pdf");
    }

    public function docx(SuratTugas $suratTugas, SuratTugasDocxService $service): BinaryFileResponse
    {
        $data = SuratTugasDocxService::prepareData($suratTugas);
        $path = $service->generate($suratTugas);
        $safeNomor = str_replace(['/', '\\'], '-', (string) ($data['nomorSurat'] !== '-' ? $data['nomorSurat'] : $suratTugas->id));

        return response()
            ->download($path, "Surat Tugas {$safeNomor}.docx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])
            ->deleteFileAfterSend(true);
    }
}
