<?php

namespace App\Services;

use App\Models\SuratTugas;
use Carbon\Carbon;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;

class SuratTugasDocxService
{
    public static function prepareData(SuratTugas $st): array
    {
        $st->loadMissing(['suratKeluar', 'peserta.user']);

        $tglSurat = $st->tanggal_surat
            ? Carbon::parse($st->tanggal_surat)->locale('id')->translatedFormat('j F Y')
            : now()->locale('id')->translatedFormat('j F Y');

        $nomorSurat = $st->suratKeluar?->nomor_lengkap ?: '-';

        $menimbangRaw = trim((string) ($st->menimbang ?? ''));
        if ($menimbangRaw === '') {
            $menimbangLines = [
                'a. Bahwa dalam rangka pelaksanaan kegiatan BPS Kota Lubuk Linggau;',
                'b. Bahwa nama yang tersebut dalam surat ini ditugaskan untuk mengikuti kegiatan dimaksud',
            ];
        } else {
            $menimbangLines = array_values(array_filter(
                array_map('trim', preg_split('/\r?\n/', $menimbangRaw)),
                fn ($l) => $l !== ''
            ));
            if (count($menimbangLines) === 1 && ! preg_match('/^[a-z]\./i', $menimbangLines[0])) {
                $menimbangLines = [
                    'a. ' . rtrim($menimbangLines[0], ';.') . ';',
                    'b. Bahwa nama yang tersebut dalam surat ini ditugaskan untuk mengikuti kegiatan dimaksud',
                ];
            }
        }

        $mengingatList = [
            '1. Undang – Undang Nomor 16 Tahun 1997 Tentang Statistik;',
            '2. Peraturan Pemerintah Nomor 51 Tahun 1999 Tentang Penyelenggaraan Statistik;',
            '3. Peraturan Presiden Republik Indonesia Nomor 1 Tahun 2025 tentang Badan Pusat Statistik;',
            '4. Peraturan Badan Pusat Statistik Nomor 3 Tahun 2025 tentang Organisasi dan Tata Kerja Badan Pusat Statistik Provinsi dan Badan Pusat Statistik Kabupaten/Kota.',
            '5. Peraturan Badan Pusat Statistik Nomor 6 Tahun 2024 tentang Pedoman pelaksanaan Perjalanan Dinas Jabatan di Lingkungan Badan Pusat Statistik.',
        ];

        return [
            'st' => $st,
            'nomorSurat' => $nomorSurat,
            'tglSurat' => $tglSurat,
            'menimbangLines' => $menimbangLines,
            'mengingatList' => $mengingatList,
            'pesertaList' => $st->peserta,
            'kepalaNama' => 'Uray Naviandi',
        ];
    }

    public function generate(SuratTugas $st): string
    {
        Settings::setOutputEscapingEnabled(true);
        $d = self::prepareData($st);

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(10.5);

        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 850,
            'marginBottom' => 850,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        $noBorder = [
            'borderTopSize' => 0, 'borderTopColor' => 'FFFFFF', 'borderTopStyle' => 'none',
            'borderBottomSize' => 0, 'borderBottomColor' => 'FFFFFF', 'borderBottomStyle' => 'none',
            'borderLeftSize' => 0, 'borderLeftColor' => 'FFFFFF', 'borderLeftStyle' => 'none',
            'borderRightSize' => 0, 'borderRightColor' => 'FFFFFF', 'borderRightStyle' => 'none',
            'borderInsideHSize' => 0, 'borderInsideHColor' => 'FFFFFF', 'borderInsideHStyle' => 'none',
            'borderInsideVSize' => 0, 'borderInsideVColor' => 'FFFFFF', 'borderInsideVStyle' => 'none',
        ];

        $logoPath = public_path('images/logo-bps.png');
        if (file_exists($logoPath)) {
            $section->addImage($logoPath, ['width' => 60, 'height' => 46, 'alignment' => Jc::CENTER]);
        }

        $section->addText('BADAN PUSAT STATISTIK', ['bold' => true, 'italic' => true, 'size' => 12, 'name' => 'Arial'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $section->addText('KOTA LUBUK LINGGAU', ['bold' => true, 'italic' => true, 'size' => 12, 'name' => 'Arial'], ['alignment' => Jc::CENTER, 'spaceAfter' => 220]);

        $section->addText('SURAT TUGAS', ['size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $section->addText('NOMOR ' . $d['nomorSurat'], ['size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 220]);

        $table = $section->addTable(array_merge($noBorder, ['cellMargin' => 30]));

        $r1 = $table->addRow();
        $r1->addCell(1700)->addText('Menimbang', ['size' => 10.5], ['spaceAfter' => 40]);
        $r1->addCell(300)->addText(':', ['size' => 10.5], ['spaceAfter' => 40]);
        $c1 = $r1->addCell(7600);
        foreach ($d['menimbangLines'] as $line) {
            $c1->addText($line, ['size' => 10.5], ['spaceAfter' => 40, 'alignment' => Jc::BOTH, 'indentation' => ['left' => 320, 'hanging' => 320]]);
        }

        $r2 = $table->addRow();
        $r2->addCell(1700)->addText('Mengingat', ['size' => 10.5], ['spaceAfter' => 40]);
        $r2->addCell(300)->addText(':', ['size' => 10.5], ['spaceAfter' => 40]);
        $c2 = $r2->addCell(7600);
        foreach ($d['mengingatList'] as $line) {
            $c2->addText($line, ['size' => 10.5], ['spaceAfter' => 40, 'alignment' => Jc::BOTH, 'indentation' => ['left' => 320, 'hanging' => 320]]);
        }

        $section->addTextBreak(1);
        $section->addText('Memberi Tugas', ['size' => 10.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 140]);

        $t2 = $section->addTable(array_merge($noBorder, ['cellMargin' => 30]));
        $rk = $t2->addRow();
        $rk->addCell(1700)->addText('Kepada', ['size' => 10.5], ['spaceAfter' => 40]);
        $rk->addCell(300)->addText(':', ['size' => 10.5], ['spaceAfter' => 40]);
        $ck = $rk->addCell(7600);
        if ($d['pesertaList']->isEmpty()) {
            $ck->addText('-', ['size' => 10.5], ['spaceAfter' => 60]);
        } elseif ($d['pesertaList']->count() === 1) {
            $p = $d['pesertaList']->first();
            $ck->addText($p->nama_lengkap, ['size' => 10.5], ['spaceAfter' => 10]);
            if (filled($p->jabatan)) {
                $ck->addText($p->jabatan, ['size' => 10.5], ['spaceAfter' => 60]);
            }
        } else {
            foreach ($d['pesertaList']->values() as $idx => $p) {
                $ck->addText(($idx + 1) . '. ' . $p->nama_lengkap, ['size' => 10.5], ['spaceAfter' => filled($p->jabatan) ? 10 : 40]);
                if (filled($p->jabatan)) {
                    $ck->addText('    ' . $p->jabatan, ['size' => 10.5], ['spaceAfter' => 40]);
                }
            }
        }

        $ru = $t2->addRow();
        $ru->addCell(1700)->addText('Untuk', ['size' => 10.5], ['spaceAfter' => 40]);
        $ru->addCell(300)->addText(':', ['size' => 10.5], ['spaceAfter' => 40]);
        $ru->addCell(7600)->addText((string) ($st->tugas ?: '-'), ['size' => 10.5], ['spaceAfter' => 40, 'alignment' => Jc::BOTH]);

        $section->addTextBreak(2);

        $ttdTable = $section->addTable($noBorder);
        $ttdRow = $ttdTable->addRow();
        $ttdRow->addCell(5100);
        $ttdCell = $ttdRow->addCell(4500);
        $ttdCell->addText('Lubuk Linggau, ' . $d['tglSurat'], ['size' => 10.5], ['spaceAfter' => 120]);
        $ttdCell->addText('Kepala Badan Pusat Statistik', ['size' => 10.5], ['spaceAfter' => 0]);
        $ttdCell->addText('Kota Lubuk Linggau,', ['size' => 10.5], ['spaceAfter' => 1050]);
        $ttdCell->addText($d['kepalaNama'], ['size' => 10.5], ['spaceAfter' => 0]);

        $tmp = tempnam(sys_get_temp_dir(), 'sipada_st_') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmp);

        return $tmp;
    }
}
