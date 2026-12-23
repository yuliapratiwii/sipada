<?php

namespace App\Services;

use App\Models\SuratKeluar;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;

class SuratKeluarDocxService
{
    public function generate(SuratKeluar $surat): string
    {
        Settings::setOutputEscapingEnabled(true);

        if ($surat->jenis === 'Nota Dinas') {
            return $this->generateNotaDinas($surat);
        }

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 900,
            'marginBottom' => 900,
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

        // 1. Kop Surat BPS Kota Lubuklinggau
        $kopTable = $section->addTable(array_merge($noBorder, ['cellMargin' => 40]));
        $kopRow = $kopTable->addRow();
        $logoCell = $kopRow->addCell(1400);
        $logoPath = public_path('images/logo-bps.png');
        if (file_exists($logoPath)) {
            $logoCell->addImage($logoPath, ['width' => 62, 'height' => 48]);
        }

        $textCell = $kopRow->addCell(8200);
        $textCell->addText('BADAN PUSAT STATISTIK', ['bold' => true, 'italic' => true, 'size' => 14, 'name' => 'Arial'], ['spaceAfter' => 0]);
        $textCell->addText('KOTA LUBUK LINGGAU', ['bold' => true, 'italic' => true, 'size' => 14, 'name' => 'Arial'], ['spaceAfter' => 40]);
        $textCell->addText('Jalan Perumdam No.01 Kelurahan Lubuk Tanjung, Kota Lubuk Linggau 31614', ['size' => 9, 'name' => 'Arial'], ['spaceAfter' => 0]);
        $textCell->addText('Telp dan Fax: (0733) 323693', ['size' => 9, 'name' => 'Arial'], ['spaceAfter' => 0]);
        $textCell->addText('Homepage: http://www.lubuklinggaukota.bps.go.id   E-mail: bps1674@bps.go.id', ['size' => 9, 'name' => 'Arial'], ['spaceAfter' => 0]);

        $section->addLine([
            'weight' => 2,
            'width' => 475,
            'height' => 0,
            'color' => '000000',
        ]);
        $section->addTextBreak(1);

        // 2. Blok Nomor / Sifat / Lampiran / Hal + Tanggal kanan
        $tglFormatted = $surat->tanggal_surat
            ? $surat->tanggal_surat->locale('id')->translatedFormat('j F Y')
            : now()->locale('id')->translatedFormat('j F Y');

        $metaTable = $section->addTable(array_merge($noBorder, ['cellMargin' => 20]));
        $metaRows = [
            ['Nomor', ':', $surat->nomor_lengkap, 'Lubuk Linggau, ' . $tglFormatted],
            ['Sifat', ':', $surat->sifat ?: 'Biasa', ''],
            ['Lampiran', ':', $surat->lampiran ?: '-', ''],
            ['Hal', ':', $surat->perihal, ''],
        ];

        foreach ($metaRows as [$label, $colon, $val, $rightText]) {
            $r = $metaTable->addRow();
            $r->addCell(1250)->addText($label, ['size' => 11], ['spaceAfter' => 20]);
            $r->addCell(250)->addText($colon, ['size' => 11], ['spaceAfter' => 20]);
            $r->addCell(4500)->addText($val, ['size' => 11, 'bold' => $label === 'Hal'], ['spaceAfter' => 20]);
            $r->addCell(3600)->addText($rightText, ['size' => 11], ['alignment' => Jc::END, 'spaceAfter' => 20]);
        }

        $section->addTextBreak(1);

        // 3. Tujuan (Yth.)
        $section->addText('Yth. ' . ($surat->alamat_tujuan ?: '-'), ['bold' => true, 'size' => 11], ['spaceAfter' => 20]);
        $section->addText('       ' . ($surat->tempat_tujuan ?: 'di tempat'), ['size' => 11], ['spaceAfter' => 160]);

        // 4. Isi Surat
        $isi = trim((string) ($surat->isi_surat ?? ''));
        if ($isi === '') {
            $isi = SuratKeluar::defaultIsiUntukJenis($surat->jenis);
        }
        foreach (preg_split('/\r?\n/', $isi) as $line) {
            $section->addText($line, ['size' => 11], ['spaceAfter' => 80, 'alignment' => Jc::BOTH]);
        }

        // 5. Paragraf Integritas WBK/WBBM & Penutup
        $section->addText(
            'Dalam rangka mendukung WBK dan WBBM, BPS Kota Lubuk Linggau berkomitmen menjaga integritas dan memegang teguh nilai-nilai ASN BerAKHLAK. Apabila dalam pelayanan kami terdapat penyimpangan/pelanggaran kode etik, mohon berkenan melaporkan melalui lapor.go.id atau WA : 0822-7877-9667.',
            ['size' => 11],
            ['spaceAfter' => 120, 'alignment' => Jc::BOTH]
        );
        $section->addText(
            'Demikian disampaikan, atas perhatian dan kerjasamanya disampaikan terima kasih.',
            ['size' => 11],
            ['spaceAfter' => 240]
        );

        // 6. Tanda Tangan
        $ttdTable = $section->addTable($noBorder);
        $ttdRow = $ttdTable->addRow();
        $ttdRow->addCell(5300);
        $ttdCell = $ttdRow->addCell(4300);
        $ttdCell->addText($surat->penandatangan_jabatan ?: 'Kepala BPS Kota Lubuk Linggau', ['size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 1150]);
        $ttdCell->addText($surat->penandatangan_nama ?: 'Uray Naviandi', ['bold' => true, 'size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        // 7. Tembusan
        $tembusanLines = array_values(array_filter(
            array_map('trim', preg_split('/\r?\n/', (string) ($surat->tembusan ?? ''))),
            fn ($l) => $l !== ''
        ));
        if (! empty($tembusanLines)) {
            $section->addTextBreak(1);
            $section->addText('Tembusan Yth.', ['bold' => true, 'size' => 10], ['spaceAfter' => 20]);
            foreach ($tembusanLines as $i => $tLine) {
                $clean = preg_replace('/^\d+\.\s*/', '', $tLine);
                $section->addText(($i + 1) . '. ' . $clean, ['size' => 10], ['spaceAfter' => 20]);
            }
        }

        // 8. Footer BerAKHLAK & #bangga melayani bangsa (digabung sejajar di kiri)
        $berakhlakPath = public_path('images/logo-berakhlak.png');
        $banggaPath = public_path('images/logo-bangga.png');
        if (file_exists($berakhlakPath) || file_exists($banggaPath)) {
            $footer = $section->addFooter();
            $fRun = $footer->addTextRun(['alignment' => Jc::START]);
            if (file_exists($berakhlakPath)) {
                $fRun->addImage($berakhlakPath, ['width' => 125, 'height' => 44]);
            }
            if (file_exists($berakhlakPath) && file_exists($banggaPath)) {
                $fRun->addText('     ');
            }
            if (file_exists($banggaPath)) {
                $fRun->addImage($banggaPath, ['width' => 100, 'height' => 42]);
            }
        }

        $tmp = tempnam(sys_get_temp_dir(), 'sipada_docx_') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmp);

        return $tmp;
    }

    protected function generateNotaDinas(SuratKeluar $surat): string
    {
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 1134,
            'marginBottom' => 1134,
            'marginLeft' => 1247,
            'marginRight' => 1247,
        ]);

        $noBorder = [
            'borderTopSize' => 0, 'borderTopColor' => 'FFFFFF', 'borderTopStyle' => 'none',
            'borderBottomSize' => 0, 'borderBottomColor' => 'FFFFFF', 'borderBottomStyle' => 'none',
            'borderLeftSize' => 0, 'borderLeftColor' => 'FFFFFF', 'borderLeftStyle' => 'none',
            'borderRightSize' => 0, 'borderRightColor' => 'FFFFFF', 'borderRightStyle' => 'none',
            'borderInsideHSize' => 0, 'borderInsideHColor' => 'FFFFFF', 'borderInsideHStyle' => 'none',
            'borderInsideVSize' => 0, 'borderInsideVColor' => 'FFFFFF', 'borderInsideVStyle' => 'none',
        ];

        $section->addText('BADAN PUSAT STATISTIK', ['size' => 13], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $section->addText('KOTA LUBUK LINGGAU', ['size' => 13], ['alignment' => Jc::CENTER, 'spaceAfter' => 240]);
        $section->addText('NOTA DINAS', ['size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $section->addText('NOMOR ' . $surat->nomor_lengkap, ['size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 280]);

        $tglFormatted = $surat->tanggal_surat
            ? $surat->tanggal_surat->locale('id')->translatedFormat('j F Y')
            : now()->locale('id')->translatedFormat('j F Y');

        $metaTable = $section->addTable(array_merge($noBorder, ['cellMargin' => 20]));
        $rows = [
            ['Yth.', ':', $surat->alamat_tujuan ?: '-'],
            ['Dari', ':', $surat->penandatangan_jabatan ?: 'Kepala BPS Kota Lubuk Linggau'],
            ['Hal', ':', $surat->perihal],
            ['Tanggal', ':', $tglFormatted],
        ];
        foreach ($rows as [$label, $colon, $val]) {
            $r = $metaTable->addRow();
            $r->addCell(1300)->addText($label, ['size' => 11], ['spaceAfter' => 40]);
            $r->addCell(250)->addText($colon, ['size' => 11], ['spaceAfter' => 40]);
            $r->addCell(7800)->addText($val, ['size' => 11], ['spaceAfter' => 40]);
        }

        $section->addTextBreak(1);

        $isi = trim((string) ($surat->isi_surat ?? ''));
        if ($isi === '') {
            $isi = SuratKeluar::defaultIsiUntukJenis('Nota Dinas');
        }
        foreach (preg_split('/\r?\n/', $isi) as $line) {
            $section->addText($line, ['size' => 11], ['spaceAfter' => 80, 'alignment' => Jc::BOTH]);
        }

        $section->addTextBreak(2);

        $ttdTable = $section->addTable($noBorder);
        $ttdRow = $ttdTable->addRow();
        $ttdRow->addCell(5300);
        $ttdCell = $ttdRow->addCell(4050);
        $ttdCell->addText('', ['size' => 11], ['spaceAfter' => 900]);
        $ttdCell->addText($surat->penandatangan_nama ?: 'Uray Naviandi, SST, M.Si.', ['size' => 11], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $tmp = tempnam(sys_get_temp_dir(), 'sipada_nd_') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmp);

        return $tmp;
    }
}
