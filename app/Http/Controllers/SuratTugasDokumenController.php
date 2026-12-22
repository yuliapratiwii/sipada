<?php

namespace App\Http\Controllers;

use App\Models\SuratTugas;
use App\Models\SuratTugasPeserta;
use App\Services\SpdDocxService;
use App\Services\SuratTugasDocxService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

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

    public static function downloadZipSuratTugas(Collection $suratTugasList, string $format = 'docx'): BinaryFileResponse
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'sipada_st_zip_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $docxService = app(SuratTugasDocxService::class);
        $tempFiles = [];

        foreach ($suratTugasList->unique('id')->values() as $idx => $st) {
            /** @var SuratTugas $st */
            $data = SuratTugasDocxService::prepareData($st);
            $pesertaName = preg_replace('/[^A-Za-z0-9._ -]+/', '', (string) ($st->peserta->first()?->nama_lengkap ?? 'Peserta'));
            $label = $data['nomorSurat'] !== '-'
                ? str_replace(['/', '\\'], '-', $data['nomorSurat'])
                : 'Urut-' . ($st->no_urut ?? $st->id);
            $entryName = sprintf('%02d_Surat_Tugas_%s_%s.%s', $idx + 1, $label, trim($pesertaName), $format);

            if ($format === 'pdf') {
                $pdfBytes = Pdf::loadView('surat-tugas.pdf', $data)->setPaper('a4')->output();
                $zip->addFromString($entryName, $pdfBytes);
            } else {
                $docPath = $docxService->generate($st);
                $tempFiles[] = $docPath;
                $zip->addFile($docPath, $entryName);
            }
        }

        $zip->close();
        foreach ($tempFiles as $tmp) {
            @unlink($tmp);
        }

        $extLabel = strtoupper($format);

        return response()
            ->download($zipPath, "Kumpulan_Surat_Tugas_{$extLabel}.zip")
            ->deleteFileAfterSend(true);
    }

    public static function downloadZipSpd(Collection $pesertaList, string $format = 'pdf'): BinaryFileResponse
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'sipada_spd_zip_') . '.zip';
        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $docxService = app(SpdDocxService::class);
        $tempFiles = [];

        foreach ($pesertaList->filter(fn (SuratTugasPeserta $p) => filled($p->nomor_spd))->values() as $idx => $peserta) {
            $data = SpdDocxService::prepareData($peserta);
            $safeNomor = str_replace(['/', '\\'], '-', (string) $peserta->nomor_spd);
            $safeName = preg_replace('/[^A-Za-z0-9._ -]+/', '', $peserta->nama_lengkap);
            $entryName = sprintf('%02d_SPD_%s_%s.%s', $idx + 1, $safeNomor, trim($safeName), $format);

            if ($format === 'pdf') {
                $pdfBytes = Pdf::loadView('spd.pdf', $data)->setPaper('a4')->output();
                $zip->addFromString($entryName, $pdfBytes);
            } else {
                $docPath = $docxService->generate($peserta);
                $tempFiles[] = $docPath;
                $zip->addFile($docPath, $entryName);
            }
        }

        $zip->close();
        foreach ($tempFiles as $tmp) {
            @unlink($tmp);
        }

        $extLabel = strtoupper($format);

        return response()
            ->download($zipPath, "Kumpulan_SPD_{$extLabel}.zip")
            ->deleteFileAfterSend(true);
    }
}
