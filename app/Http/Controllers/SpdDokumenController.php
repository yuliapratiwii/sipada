<?php

namespace App\Http\Controllers;

use App\Models\SuratTugasPeserta;
use App\Services\SpdDocxService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SpdDokumenController extends Controller
{
    public function cetak(SuratTugasPeserta $peserta): View
    {
        return view('spd.cetak', SpdDocxService::prepareData($peserta));
    }

    public function pdf(SuratTugasPeserta $peserta): Response
    {
        $data = SpdDocxService::prepareData($peserta);
        $safeNomor = str_replace(['/', '\\'], '-', (string) ($peserta->nomor_spd ?: $peserta->id));

        return Pdf::loadView('spd.pdf', $data)->setPaper('a4')->download("SPD {$safeNomor}.pdf");
    }

    public function docx(SuratTugasPeserta $peserta, SpdDocxService $service): BinaryFileResponse
    {
        $path = $service->generate($peserta);
        $safeNomor = str_replace(['/', '\\'], '-', (string) ($peserta->nomor_spd ?: $peserta->id));

        return response()
            ->download($path, "SPD {$safeNomor}.docx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])
            ->deleteFileAfterSend(true);
    }
}
