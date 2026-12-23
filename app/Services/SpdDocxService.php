<?php

namespace App\Services;

use App\Models\SuratTugasPeserta;
use Carbon\Carbon;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;

class SpdDocxService
{
    public static function prepareData(SuratTugasPeserta $peserta): array
    {
        $peserta->loadMissing(['suratTugas.suratKeluar', 'user']);
        $st = $peserta->suratTugas;

        $mulai = $st?->tanggal_mulai ? Carbon::parse($st->tanggal_mulai) : now();
        $selesai = $st?->tanggal_selesai ? Carbon::parse($st->tanggal_selesai) : $mulai->copy();
        $lamaHari = max(1, (int) $mulai->diffInDays($selesai) + 1);

        $terbilangMap = [
            1 => 'Satu', 2 => 'Dua', 3 => 'Tiga', 4 => 'Empat', 5 => 'Lima',
            6 => 'Enam', 7 => 'Tujuh', 8 => 'Delapan', 9 => 'Sembilan', 10 => 'Sepuluh',
            11 => 'Sebelas', 12 => 'Dua Belas', 13 => 'Tiga Belas', 14 => 'Empat Belas',
            15 => 'Lima Belas',
        ];
        $lamaTerbilang = $terbilangMap[$lamaHari] ?? (string) $lamaHari;

        $makRaw = trim((string) ($st?->mak ?? ''));
        $parts = $makRaw !== '' ? array_values(array_filter(explode('.', $makRaw), fn ($v) => $v !== '')) : [];
        $programCode = count($parts) >= 3 ? "{$parts[0]}.{$parts[1]}.{$parts[2]}" : ($parts[0] ?? '-');
        $aktivitasCode = $parts[3] ?? '-';
        $kroCode = count($parts) >= 5 ? "{$aktivitasCode}.{$parts[4]}" : $aktivitasCode;
        $roCode = count($parts) >= 6 ? "{$kroCode}.{$parts[5]}" : $kroCode;
        $komponenCode = $parts[6] ?? '-';
        $subKomponenCode = $parts[7] ?? '-';
        $akunCode = $parts[8] ?? (count($parts) > 0 ? end($parts) : '-');

        $tglSurat = $st?->tanggal_surat
            ? Carbon::parse($st->tanggal_surat)->locale('id')->translatedFormat('j F Y')
            : $mulai->locale('id')->translatedFormat('j F Y');

        return [
            'peserta' => $peserta,
            'st' => $st,
            'ppkNama' => 'Dian Apriyani, S.Si.',
            'ppkNip' => '198512092010032002',
            'lamaHari' => $lamaHari,
            'lamaTerbilang' => $lamaTerbilang,
            'tglMulai' => $mulai->locale('id')->translatedFormat('j F Y'),
            'tglSelesai' => $selesai->locale('id')->translatedFormat('j F Y'),
            'tglSurat' => $tglSurat,
            'programCode' => $programCode,
            'aktivitasCode' => $aktivitasCode,
            'kroCode' => $kroCode,
            'roCode' => $roCode,
            'komponenCode' => $komponenCode,
            'subKomponenCode' => $subKomponenCode,
            'akunCode' => $akunCode,
        ];
    }

    public function generate(SuratTugasPeserta $peserta): string
    {
        Settings::setOutputEscapingEnabled(true);
        $d = self::prepareData($peserta);
        $st = $d['st'];

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(9.5);

        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => 720,
            'marginBottom' => 720,
            'marginLeft' => 850,
            'marginRight' => 850,
        ]);

        $noBorder = [
            'borderTopSize' => 0, 'borderTopColor' => 'FFFFFF', 'borderTopStyle' => 'none',
            'borderBottomSize' => 0, 'borderBottomColor' => 'FFFFFF', 'borderBottomStyle' => 'none',
            'borderLeftSize' => 0, 'borderLeftColor' => 'FFFFFF', 'borderLeftStyle' => 'none',
            'borderRightSize' => 0, 'borderRightColor' => 'FFFFFF', 'borderRightStyle' => 'none',
            'borderInsideHSize' => 0, 'borderInsideHColor' => 'FFFFFF', 'borderInsideHStyle' => 'none',
            'borderInsideVSize' => 0, 'borderInsideVColor' => 'FFFFFF', 'borderInsideVStyle' => 'none',
        ];

        $hdrTable = $section->addTable($noBorder);
        $hdrRow = $hdrTable->addRow();
        $leftHdr = $hdrRow->addCell(6200);
        $leftHdr->addText('BADAN PUSAT STATISTIK', ['size' => 10], ['spaceAfter' => 20]);
        $leftHdr->addText('KOTA LUBUK LINGGAU', ['size' => 10], ['spaceAfter' => 20]);

        $rightHdr = $hdrRow->addCell(4000);
        $rightHdr->addText('Nomor  : ' . ($peserta->nomor_spd ?: '-'), ['size' => 9.5], ['spaceAfter' => 20]);
        $rightHdr->addText('Lembar :', ['size' => 9.5], ['spaceAfter' => 20]);

        $section->addTextBreak(1);
        $section->addText('SURAT PERJALANAN DINAS (SPD)', ['bold' => true, 'underline' => 'single', 'size' => 10.5], ['alignment' => Jc::CENTER, 'spaceAfter' => 140]);

        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginTop' => 45,
            'cellMarginBottom' => 45,
            'cellMarginLeft' => 80,
            'cellMarginRight' => 80,
        ]);

        $addRow = function (string $no, string|array $col2, string|array $col3) use ($table) {
            $r = $table->addRow();
            $r->addCell(450)->addText($no, ['size' => 9], ['spaceAfter' => 0]);
            $c2 = $r->addCell(3950);
            foreach ((array) $col2 as $line) {
                $c2->addText($line, ['size' => 9], ['spaceAfter' => 20]);
            }
            $c3 = $r->addCell(5800);
            foreach ((array) $col3 as $line) {
                $c3->addText($line, ['size' => 9], ['spaceAfter' => 20]);
            }
        };

        $addRow('1.', 'Pejabat Pembuat Komitmen', $d['ppkNama']);
        $addRow('2.', 'Nama pegawai yang melaksanakan perjalanan dinas', $peserta->nama_lengkap);
        $addRow('3.', [
            'a. Pangkat dan golongan',
            'b. Jabatan / Instansi',
            'c. Tingkat Biaya Perjalanan Dinas',
        ], [
            $peserta->golongan ?: '-',
            ($peserta->jabatan ?: '-') . ' / BPS Kota Lubuk Linggau',
            'C',
        ]);
        $addRow('4.', 'Maksud perjalanan dinas', (string) ($st?->tugas ?? '-'));
        $addRow('5.', 'Alat Angkutan yang dipergunakan', (string) ($st?->angkutan ?: 'Kendaraan Umum'));
        $addRow('6.', [
            'a. Tempat keberangkatan',
            'b. Tempat tujuan',
        ], [
            (string) ($st?->tempat_berangkat ?: 'Kota Lubuk Linggau'),
            (string) ($st?->tujuan ?: '-'),
        ]);
        $addRow('7.', [
            'a. Lamanya perjalanan dinas',
            'b. Tanggal berangkat',
            'c. Tanggal harus kembali/tiba ditempat baru *)',
        ], [
            "{$d['lamaHari']} ({$d['lamaTerbilang']}) hari",
            $d['tglMulai'],
            $d['tglSelesai'],
        ]);

        // Row 8: Pengikut
        $r8 = $table->addRow();
        $r8->addCell(450)->addText('8.', ['size' => 9], ['spaceAfter' => 0]);
        $r8->addCell(3950)->addText('Pengikut', ['size' => 9], ['spaceAfter' => 0]);
        $r8->addCell(5800)->addText('Umur        |  Hubungan keluarga/keterangan', ['size' => 9], ['spaceAfter' => 260]);

        // Row 9: Pembebanan Anggaran
        $addRow('9.', [
            'Pembebanan Anggaran',
            '    Program',
            '    Aktivitas',
            '    KRO RO',
            '    Komponen / Sub Komponen',
            'a. Instansi',
            'b. Mata Anggaran',
        ], [
            '',
            $d['programCode'],
            $d['aktivitasCode'],
            "{$d['kroCode']} / {$d['roCode']}",
            "{$d['komponenCode']} / {$d['subKomponenCode']}",
            'Badan Pusat Statistik Kota Lubuk Linggau',
            $d['akunCode'],
        ]);

        $addRow('10.', 'Keterangan lain-lain', '');

        $section->addTextBreak(1);

        $ttdTable = $section->addTable($noBorder);
        $ttdRow = $ttdTable->addRow();
        $ttdRow->addCell(5800);
        $ttdCell = $ttdRow->addCell(4400);
        $ttdCell->addText('Dikeluarkan di : Lubuk Linggau', ['size' => 9], ['spaceAfter' => 20]);
        $ttdCell->addText('Pada tanggal   : ' . $d['tglSurat'], ['size' => 9], ['spaceAfter' => 120]);
        $ttdCell->addText('Pejabat Pembuat Komitmen', ['size' => 9], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $ttdCell->addText('Badan Pusat Statistik', ['size' => 9], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $ttdCell->addText('Kota Lubuk Linggau', ['size' => 9], ['alignment' => Jc::CENTER, 'spaceAfter' => 700]);
        $ttdCell->addText($d['ppkNama'], ['underline' => 'single', 'size' => 9], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $ttdCell->addText('NIP. ' . $d['ppkNip'], ['size' => 9], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $section->addText('Tembusan disampaikan kepada:', ['size' => 8.5], ['spaceAfter' => 20]);
        $section->addText('1.', ['size' => 8.5], ['spaceAfter' => 10]);
        $section->addText('2.', ['size' => 8.5], ['spaceAfter' => 0]);

        $tmp = tempnam(sys_get_temp_dir(), 'sipada_spd_') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmp);

        return $tmp;
    }
}
