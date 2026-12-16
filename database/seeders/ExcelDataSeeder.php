<?php

namespace Database\Seeders;

use App\Models\KodeArsip;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratTugas;
use App\Models\SuratTugasPeserta;
use App\Models\UrutanNomor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ExcelDataSeeder extends Seeder
{
    public function run(): void
    {
        ini_set('memory_limit', '512M');

        $adminId = User::query()->where('email', 'admin@bps16740.go.id')->value('id');
        $pegawaiId = User::query()->where('email', 'pegawai@bps16740.go.id')->value('id');

        $fileSurat = base_path('Template Surat Masuk & Surat Keluar.xlsx');
        $fileTugas = base_path('Template Surat Tugas BPS Kota Lubuklinggau.xlsx');

        if (file_exists($fileSurat)) {
            $reader = IOFactory::createReaderForFile($fileSurat);
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly(['Kode Arsip', 'Daftar Surat 2026']);
            $ssSurat = $reader->load($fileSurat);

            $this->seedKodeArsip($ssSurat->getSheetByName('Kode Arsip'));
            $this->seedDaftarSurat($ssSurat->getSheetByName('Daftar Surat 2026'), $adminId, $pegawaiId);
        }

        if (file_exists($fileTugas)) {
            $reader2 = IOFactory::createReaderForFile($fileTugas);
            $reader2->setReadDataOnly(true);
            $reader2->setLoadSheetsOnly(['2026']);
            $ssTugas = $reader2->load($fileTugas);

            $this->seedSuratTugas($ssTugas->getSheetByName('2026'), $pegawaiId);
        }
    }

    private function seedKodeArsip($sheet): void
    {
        if (! $sheet) {
            return;
        }

        $rows = $sheet->toArray(null, false, false, true);
        $batch = [];
        $now = now()->toDateTimeString();

        foreach ($rows as $r) {
            $kategori = trim((string) ($r['A'] ?? ''));
            $kode = trim((string) ($r['B'] ?? ''));
            $uraian = trim((string) ($r['C'] ?? ''));

            if (! preg_match('/^[A-Z]{2}\.\d{3}$/', $kode) || $uraian === '') {
                continue;
            }

            $batch[$kode] = [
                'kode' => $kode,
                'uraian' => $uraian,
                'kategori' => $kategori !== '' ? $kategori : substr($kode, 0, 2),
                'aktif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk(array_values($batch), 300) as $chunk) {
            KodeArsip::query()->upsert($chunk, ['kode'], ['uraian', 'kategori', 'aktif', 'updated_at']);
        }
    }

    private function seedDaftarSurat($sheet, ?int $adminId, ?int $pegawaiId): void
    {
        if (! $sheet) {
            return;
        }

        $rows = $sheet->toArray(null, false, false, true);
        $agendaCounter = 0;
        $maxNoColA = 0;
        $maxB16740 = 0;
        $usedNomorLengkap = [];
        $masukBatch = [];
        $keluarBatch = [];
        $now = now()->toDateTimeString();

        foreach ($rows as $idx => $r) {
            if ($idx <= 3) {
                continue;
            }

            $hasMasuk = trim((string) ($r['B'] ?? '')) !== ''
                || trim((string) ($r['E'] ?? '')) !== ''
                || trim((string) ($r['F'] ?? '')) !== '';

            $hasKeluar = trim((string) ($r['G'] ?? '')) !== ''
                || trim((string) ($r['H'] ?? '')) !== ''
                || trim((string) ($r['I'] ?? '')) !== '';

            if (! $hasMasuk && ! $hasKeluar) {
                continue;
            }

            $noColA = trim((string) ($r['A'] ?? ''));
            if (is_numeric($noColA)) {
                $maxNoColA = max($maxNoColA, (int) $noColA);
            }

            if ($hasMasuk) {
                $agendaCounter++;
                $tglDiterima = $this->parseDate($r['C'] ?? null) ?? Carbon::create(2026, 1, 2);
                $pengirim = trim((string) ($r['E'] ?? ''));
                $perihal = trim((string) ($r['F'] ?? ''));

                $masukBatch[] = [
                    'tahun' => 2026,
                    'no_agenda' => $agendaCounter,
                    'nomor_surat_pengirim' => trim((string) ($r['B'] ?? '')) ?: null,
                    'tanggal_surat' => $tglDiterima->toDateString(),
                    'tanggal_diterima' => $tglDiterima->toDateString(),
                    'nama_penerima' => trim((string) ($r['D'] ?? '')) ?: null,
                    'pengirim' => $pengirim !== '' ? $pengirim : null,
                    'kategori' => $this->inferKategoriMasuk($pengirim, $perihal),
                    'perihal' => $perihal !== '' ? $perihal : '-',
                    'status' => SuratMasuk::STATUS_SELESAI,
                    'pencatat_id' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($hasKeluar) {
                $tglSurat = $this->parseDate($r['G'] ?? null) ?? Carbon::create(2026, 1, 2);
                $alamat = trim((string) ($r['H'] ?? ''));
                $perihal = trim((string) ($r['I'] ?? ''));
                $tglKegiatan = trim((string) ($r['J'] ?? ''));
                $penyusun = trim((string) ($r['K'] ?? ''));
                $kodeArsip = strtoupper(str_replace(' ', '', trim((string) ($r['L'] ?? ''))));
                $catatan = trim((string) ($r['N'] ?? ''));

                $isVoid = stripos($catatan, 'batal') !== false;
                $nomorUrut = is_numeric($noColA) ? (int) $noColA : 0;
                $nomorLengkap = null;

                foreach (['N', 'G', 'H', 'I', 'M', 'O'] as $col) {
                    $val = trim((string) ($r[$col] ?? ''));
                    if (preg_match('/B-\s*(\d+)\/16740\/([A-Z0-9.\s]+)\/(\d{4})/i', $val, $m)) {
                        $urut = (int) $m[1];
                        $maxB16740 = max($maxB16740, $urut);
                        $nomorUrut = $urut;
                        $kodeClean = strtoupper(str_replace(' ', '', $m[2]));
                        $nomorLengkap = sprintf('B-%03d/16740/%s/%s', $urut, $kodeClean, $m[3]);
                        break;
                    }
                }

                if ($nomorLengkap === null) {
                    $kodeForNum = $kodeArsip !== '' ? $kodeArsip : 'UM.000';
                    $urutPad = $nomorUrut > 0 ? sprintf('%03d', $nomorUrut) : sprintf('R%04d', $idx);
                    $nomorLengkap = sprintf('B-%s/16740/%s/2026', $urutPad, $kodeForNum);
                }

                if (isset($usedNomorLengkap[$nomorLengkap])) {
                    $nomorLengkap .= " (Dup R{$idx})";
                }
                $usedNomorLengkap[$nomorLengkap] = true;

                $keluarBatch[] = [
                    'jenis' => $this->inferJenisKeluar($perihal),
                    'jenis_urutan' => 'SURAT_BERSAMA',
                    'tahun' => 2026,
                    'nomor_urut' => $nomorUrut,
                    'nomor_lengkap' => $nomorLengkap,
                    'tanggal_surat' => $tglSurat->toDateString(),
                    'alamat_tujuan' => $alamat !== '' ? $alamat : null,
                    'perihal' => $perihal !== '' ? $perihal : '-',
                    'kode_arsip' => $kodeArsip !== '' ? $kodeArsip : null,
                    'tanggal_kegiatan' => $tglKegiatan !== '' ? $tglKegiatan : null,
                    'penyusun_id' => $pegawaiId,
                    'penyusun_nama' => $penyusun !== '' ? $penyusun : null,
                    'status' => $isVoid ? SuratKeluar::STATUS_VOID : SuratKeluar::STATUS_TERKIRIM,
                    'alasan_void' => $isVoid ? 'Surat batal (impor Excel 2026)' : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($masukBatch, 300) as $chunk) {
            SuratMasuk::query()->insert($chunk);
        }
        foreach (array_chunk($keluarBatch, 300) as $chunk) {
            SuratKeluar::query()->insert($chunk);
        }

        $maxBersama = max($maxNoColA, $maxB16740, $agendaCounter);
        UrutanNomor::query()->updateOrCreate(
            ['jenis_urutan' => 'SURAT_BERSAMA', 'tahun' => 2026],
            ['nomor_terakhir' => $maxBersama]
        );
    }

    private function seedSuratTugas($sheet, ?int $pegawaiId): void
    {
        if (! $sheet) {
            return;
        }

        $rows = $sheet->toArray(null, false, false, true);
        $maxSpd = 0;
        $maxNoUrut = 0;
        $usedSpd = [];
        $usedStNomor = [];
        $seq = 0;
        $now = now()->toDateTimeString();

        $skBatch = [];
        $parsedItems = [];

        foreach ($rows as $idx => $r) {
            if ($idx < 10) {
                continue;
            }

            $nama = trim((string) ($r['E'] ?? ''));
            $tugas = trim((string) ($r['J'] ?? ''));
            if ($nama === '' && $tugas === '') {
                continue;
            }

            $seq++;
            $noColA = trim((string) ($r['A'] ?? ''));
            $noUrut = is_numeric($noColA) ? (int) $noColA : $seq;
            $maxNoUrut = max($maxNoUrut, $noUrut);

            $tglSurat = $this->parseDate($r['Q'] ?? null) ?? $this->parseDate($r['O'] ?? null) ?? Carbon::create(2026, 1, 2);
            $tujuan = trim((string) ($r['K'] ?? ''));
            $mak = trim((string) ($r['D'] ?? ''));
            $kodeArsip = strtoupper(str_replace(' ', '', trim((string) ($r['T'] ?? '')))) ?: 'KP.650';

            $rawSpd = trim((string) ($r['S'] ?? ''));
            $spdClean = ($rawSpd !== '' && $rawSpd !== '-') ? preg_replace('/\s+/', '', $rawSpd) : null;
            $urutSpd = null;
            if ($spdClean !== null && preg_match('/^(\d+)\/16740\/SPD/i', $spdClean, $m)) {
                $urutSpd = (int) $m[1];
                if ($urutSpd < 10000) {
                    $maxSpd = max($maxSpd, $urutSpd);
                }
            }

            if ($spdClean !== null) {
                if (isset($usedSpd[$spdClean])) {
                    $spdClean .= " (Dup R{$idx})";
                }
                $usedSpd[$spdClean] = true;
            }

            $nomorSt = null;
            if ($spdClean !== null) {
                $nomorSt = sprintf('ST-%04d/16740/%s/2026', $noUrut, $kodeArsip);
                if (isset($usedStNomor[$nomorSt])) {
                    $nomorSt .= " (Dup R{$idx})";
                }
                $usedStNomor[$nomorSt] = true;

                $skBatch[] = [
                    'jenis' => 'Surat Tugas',
                    'jenis_urutan' => 'SURAT_TUGAS',
                    'tahun' => 2026,
                    'nomor_urut' => $noUrut,
                    'nomor_lengkap' => $nomorSt,
                    'tanggal_surat' => $tglSurat->toDateString(),
                    'alamat_tujuan' => $tujuan !== '' ? $tujuan : null,
                    'perihal' => $tugas !== '' ? $tugas : '-',
                    'kode_arsip' => $kodeArsip,
                    'penyusun_id' => $pegawaiId,
                    'status' => SuratKeluar::STATUS_TERKIRIM,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $nip = trim((string) ($r['F'] ?? ''));
            $gol = trim((string) ($r['G'] ?? ''));
            $jabatan = trim((string) ($r['H'] ?? ''));

            $parsedItems[] = [
                'nomor_st' => $nomorSt,
                'st' => [
                    'no_urut' => $noUrut,
                    'tanggal_surat' => $tglSurat->toDateString(),
                    'jenis' => trim((string) ($r['B'] ?? '')) ?: 'Lainnya (Tidak Dibayar)',
                    'sumber_anggaran' => trim((string) ($r['C'] ?? '')) ?: 'DIPA',
                    'mak' => $mak !== '' ? $mak : null,
                    'menimbang' => trim((string) ($r['I'] ?? '')) ?: null,
                    'tugas' => $tugas !== '' ? $tugas : '-',
                    'tujuan' => $tujuan !== '' ? $tujuan : null,
                    'tempat_berangkat' => trim((string) ($r['L'] ?? '')) ?: 'BPS Kota Lubuklinggau',
                    'tempat_kembali' => trim((string) ($r['M'] ?? '')) ?: 'BPS Kota Lubuklinggau',
                    'angkutan' => trim((string) ($r['N'] ?? '')) ?: null,
                    'tanggal_mulai' => $this->parseDate($r['O'] ?? null)?->toDateString(),
                    'tanggal_selesai' => $this->parseDate($r['P'] ?? null)?->toDateString(),
                    'lembar_visum' => trim((string) ($r['R'] ?? '')) ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                'peserta' => [
                    'user_id' => null,
                    'nama_mitra' => $nama !== '' ? $nama : '-',
                    'nip' => ($nip !== '' && $nip !== '-') ? $nip : null,
                    'golongan' => ($gol !== '' && $gol !== '-') ? $gol : null,
                    'jabatan' => ($jabatan !== '' && $jabatan !== '-') ? $jabatan : null,
                    'nomor_spd' => $spdClean,
                    'nomor_urut_spd' => $urutSpd,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ];
        }

        DB::transaction(function () use ($skBatch, $parsedItems) {
            foreach (array_chunk($skBatch, 300) as $chunk) {
                SuratKeluar::query()->insert($chunk);
            }

            $skMap = SuratKeluar::query()
                ->where('jenis_urutan', 'SURAT_TUGAS')
                ->pluck('id', 'nomor_lengkap')
                ->all();

            $stBatch = [];
            foreach ($parsedItems as $item) {
                $stRow = $item['st'];
                $stRow['surat_keluar_id'] = $item['nomor_st'] ? ($skMap[$item['nomor_st']] ?? null) : null;
                $stBatch[] = $stRow;
            }

            foreach (array_chunk($stBatch, 300) as $chunk) {
                SuratTugas::query()->insert($chunk);
            }

            $stIds = SuratTugas::query()->orderBy('id')->pluck('id')->all();
            $pesertaBatch = [];
            foreach ($parsedItems as $i => $item) {
                $pRow = $item['peserta'];
                $pRow['surat_tugas_id'] = $stIds[$i];
                $pesertaBatch[] = $pRow;
            }

            foreach (array_chunk($pesertaBatch, 300) as $chunk) {
                SuratTugasPeserta::query()->insert($chunk);
            }
        });

        UrutanNomor::query()->updateOrCreate(
            ['jenis_urutan' => 'SPD', 'tahun' => 2026],
            ['nomor_terakhir' => $maxSpd]
        );

        UrutanNomor::query()->updateOrCreate(
            ['jenis_urutan' => 'SURAT_TUGAS', 'tahun' => 2026],
            ['nomor_terakhir' => $maxNoUrut]
        );
    }

    private function inferKategoriMasuk(string $pengirim, string $perihal): string
    {
        $text = strtolower($pengirim . ' ' . $perihal);
        if (str_contains($text, 'undangan')) {
            return 'Undangan Kegiatan';
        }
        if (str_contains($text, 'narasumber')) {
            return 'Permohonan Narasumber';
        }
        if (str_contains($text, 'permohonan data') || str_contains($text, 'permintaan data')) {
            return 'Permohonan Data';
        }
        if (str_contains($text, 'provinsi') || str_contains($text, 'sumsel') || str_contains($text, '16000')) {
            return 'Surat dari BPS Provinsi';
        }
        if (str_contains($text, 'bps kab') || str_contains($text, 'bps kota')) {
            return 'Surat dari BPS Kab/Kota Lain';
        }

        return 'Lainnya';
    }

    private function inferJenisKeluar(string $perihal): string
    {
        $text = strtolower($perihal);
        if (str_contains($text, 'undangan')) {
            return 'Surat Undangan';
        }
        if (str_contains($text, 'permohonan') || str_contains($text, 'permintaan')) {
            return 'Surat Permohonan';
        }
        if (str_contains($text, 'peminjaman') || str_contains($text, 'pinjam')) {
            return 'Surat Peminjaman';
        }
        if (str_contains($text, 'nota dinas')) {
            return 'Nota Dinas';
        }
        if (str_contains($text, 'keputusan') || preg_match('/\bsk\b/', $text)) {
            return 'Surat Keputusan (SK)';
        }
        if (str_contains($text, 'bast') || str_contains($text, 'serah terima')) {
            return 'BAST';
        }
        if (str_contains($text, 'surat tugas')) {
            return 'Surat Tugas';
        }

        return 'Lainnya';
    }

    private function parseDate(mixed $val): ?Carbon
    {
        if ($val === null || $val === '') {
            return null;
        }

        if (is_numeric($val)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $val));
            } catch (\Throwable) {
                return null;
            }
        }

        $str = trim((string) $val);
        $months = [
            'januari' => 'January', 'jan' => 'Jan',
            'februari' => 'February', 'feb' => 'Feb',
            'maret' => 'March', 'mar' => 'Mar',
            'april' => 'April', 'apr' => 'Apr',
            'mei' => 'May',
            'juni' => 'June', 'jun' => 'Jun',
            'juli' => 'July', 'jul' => 'Jul',
            'agustus' => 'August', 'agu' => 'Aug', 'agt' => 'Aug',
            'september' => 'September', 'sep' => 'Sep',
            'oktober' => 'October', 'okt' => 'Oct',
            'november' => 'November', 'nov' => 'Nov',
            'desember' => 'December', 'des' => 'Dec',
        ];

        $normalized = strtolower($str);
        $normalized = preg_replace('/[^a-z0-9\s\-\/]/', ' ', $normalized);
        foreach ($months as $id => $en) {
            $normalized = preg_replace('/\b' . $id . '\b/', $en, $normalized);
        }

        try {
            return Carbon::parse(trim($normalized));
        } catch (\Throwable) {
            return null;
        }
    }
}
