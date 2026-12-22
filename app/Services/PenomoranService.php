<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Pengaturan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\SuratTugas;
use App\Models\SuratTugasPeserta;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PenomoranService
{
    public const JENIS_URUTAN_MAP = [
        'Nota Dinas' => 'NOTA_DINAS',
        'Surat Keputusan (SK)' => 'SK',
        'BAST' => 'BAST',
    ];

    public function resolveJenisUrutan(string $jenis): string
    {
        return self::JENIS_URUTAN_MAP[$jenis] ?? 'SURAT_BERSAMA';
    }

    public function pratinjauFormat(string $jenis, ?string $kodeArsip = null, ?int $tahun = null): string
    {
        $tahun ??= (int) Pengaturan::getValue('tahun_aktif', (string) now()->year);
        $satker = Pengaturan::getValue('kode_satker', '16740');
        $digit = max(1, (int) Pengaturan::getValue('digit_urut', '3'));
        $kode = trim((string) $kodeArsip) !== '' ? trim((string) $kodeArsip) : 'KODE';
        $jenisUrutan = $this->resolveJenisUrutan($jenis);

        $last = (int) (DB::table('urutan_nomor')
            ->where('jenis_urutan', $jenisUrutan)
            ->where('tahun', $tahun)
            ->value('nomor_terakhir') ?? 0);

        $nextStr = str_pad((string) ($last + 1), $digit, '0', STR_PAD_LEFT);

        return $this->applyTemplate($this->getTemplateForJenis($jenis), $nextStr, $satker, $kode, $tahun);
    }

    public function pratinjauSpd(?string $kodeArsip = null, ?int $tahun = null): string
    {
        $tahun ??= (int) Pengaturan::getValue('tahun_aktif', (string) now()->year);
        $satker = Pengaturan::getValue('kode_satker', '16740');
        $digit = max(1, (int) Pengaturan::getValue('digit_urut', '3'));
        $kode = trim((string) $kodeArsip) !== '' ? trim((string) $kodeArsip) : 'KODE';

        $last = (int) (DB::table('urutan_nomor')
            ->where('jenis_urutan', 'SPD')
            ->where('tahun', $tahun)
            ->value('nomor_terakhir') ?? 0);

        $nextStr = str_pad((string) ($last + 1), $digit, '0', STR_PAD_LEFT);
        $template = Pengaturan::getValue('format_spd', '{urut}/{satker}/SPD/{kode_arsip}/{tahun}');

        return $this->applyTemplate($template, $nextStr, $satker, $kode, $tahun);
    }

    public function terbitkanSuratKeluar(array $data, int $userId, ?string $ip = null): SuratKeluar
    {
        $jenis = $data['jenis'] ?? 'Lainnya';
        $jenisUrutan = $this->resolveJenisUrutan($jenis);
        $tanggalSurat = isset($data['tanggal_surat']) ? Carbon::parse($data['tanggal_surat']) : now();
        $tahun = (int) ($data['tahun'] ?? $tanggalSurat->year);
        $kodeArsip = strtoupper(trim((string) ($data['kode_arsip'] ?? 'UM.000')));

        $this->ensureSequenceRow($jenisUrutan, $tahun);

        return DB::transaction(function () use ($data, $jenis, $jenisUrutan, $tanggalSurat, $tahun, $kodeArsip, $userId, $ip) {
            $urut = $this->nextSequence($jenisUrutan, $tahun);
            $nomorLengkap = $this->formatNomor($jenis, $urut, $kodeArsip, $tahun);

            $surat = SuratKeluar::query()->create([
                'jenis' => $jenis,
                'jenis_urutan' => $jenisUrutan,
                'tahun' => $tahun,
                'nomor_urut' => $urut,
                'nomor_lengkap' => $nomorLengkap,
                'tanggal_surat' => $tanggalSurat->toDateString(),
                'alamat_tujuan' => $data['alamat_tujuan'] ?? null,
                'tempat_tujuan' => $data['tempat_tujuan'] ?? 'di tempat',
                'perihal' => $data['perihal'],
                'sifat' => $data['sifat'] ?? 'Biasa',
                'lampiran' => $data['lampiran'] ?? '-',
                'isi_surat' => $data['isi_surat'] ?? null,
                'penandatangan_jabatan' => $data['penandatangan_jabatan'] ?? 'Kepala BPS Kota Lubuk Linggau',
                'penandatangan_nama' => $data['penandatangan_nama'] ?? 'Uray Naviandi',
                'tembusan' => $data['tembusan'] ?? null,
                'kode_arsip' => $kodeArsip,
                'tanggal_kegiatan' => $data['tanggal_kegiatan'] ?? null,
                'penyusun_id' => $userId,
                'penyusun_nama' => $data['penyusun_nama'] ?? null,
                'status' => $data['status'] ?? SuratKeluar::STATUS_DRAF_NOMOR,
                'file_scan' => $data['file_scan'] ?? null,
            ]);

            AuditLog::record(
                'TERBITKAN_NOMOR',
                'surat_keluar',
                $surat->id,
                [
                    'nomor_lengkap' => $surat->nomor_lengkap,
                    'jenis' => $surat->jenis,
                    'tahun' => $tahun,
                ],
                $userId,
                $ip
            );

            return $surat;
        }, 3);
    }

    public function terbitkanSuratTugas(array $dataSurat, array $pesertaList, int $userId, ?string $ip = null): SuratTugas
    {
        if (empty($pesertaList)) {
            throw new InvalidArgumentException('Minimal harus ada 1 peserta pada Surat Tugas.');
        }

        $tanggalSurat = isset($dataSurat['tanggal_surat']) ? Carbon::parse($dataSurat['tanggal_surat']) : now();
        $tahun = (int) ($dataSurat['tahun'] ?? $tanggalSurat->year);
        $kodeArsip = strtoupper(trim((string) ($dataSurat['kode_arsip'] ?? 'KP.650')));
        $terbitkanSpd = (bool) ($dataSurat['terbitkan_spd'] ?? true);

        $pegawaiList = [];
        $mitraList = [];
        $seenUserIds = [];
        foreach ($pesertaList as $p) {
            $isPegawai = ($p['tipe_peserta'] ?? (! empty($p['user_id']) ? 'PEGAWAI' : 'MITRA')) === 'PEGAWAI';
            if ($isPegawai) {
                if (! empty($p['user_id'])) {
                    $uid = (int) $p['user_id'];
                    if (isset($seenUserIds[$uid])) {
                        throw new InvalidArgumentException('Pegawai yang sama tidak boleh dipilih lebih dari satu kali dalam 1 Surat Tugas.');
                    }
                    $seenUserIds[$uid] = true;
                }
                $pegawaiList[] = $p;
            } else {
                $mitraList[] = $p;
            }
        }

        $this->ensureSequenceRow('SURAT_TUGAS', $tahun);
        $this->ensureSequenceRow('SURAT_BERSAMA', $tahun);
        if (! empty($pegawaiList) && $terbitkanSpd) {
            $this->ensureSequenceRow('SPD', $tahun);
        }

        return DB::transaction(function () use ($dataSurat, $pegawaiList, $mitraList, $tanggalSurat, $tahun, $kodeArsip, $terbitkanSpd, $userId, $ip) {
            $primarySuratTugas = null;
            $spdNumbers = [];
            $createdIds = [];

            if (! empty($pegawaiList)) {
                $urutSt = $this->nextSequence('SURAT_BERSAMA', $tahun);
                $nomorSt = $this->formatNomor('Surat Tugas', $urutSt, $kodeArsip, $tahun);

                $suratKeluar = SuratKeluar::query()->create([
                    'jenis' => 'Surat Tugas',
                    'jenis_urutan' => 'SURAT_BERSAMA',
                    'tahun' => $tahun,
                    'nomor_urut' => $urutSt,
                    'nomor_lengkap' => $nomorSt,
                    'tanggal_surat' => $tanggalSurat->toDateString(),
                    'alamat_tujuan' => $dataSurat['tujuan'] ?? null,
                    'perihal' => $dataSurat['tugas'],
                    'kode_arsip' => $kodeArsip,
                    'penyusun_id' => $userId,
                    'status' => SuratKeluar::STATUS_DRAF_NOMOR,
                ]);

                $noUrutSt = $this->nextSequence('SURAT_TUGAS', $tahun);
                $primarySuratTugas = SuratTugas::query()->create([
                    'no_urut' => $noUrutSt,
                    'surat_keluar_id' => $suratKeluar->id,
                    'tanggal_surat' => $tanggalSurat->toDateString(),
                    'jenis' => $dataSurat['jenis'],
                    'sumber_anggaran' => $dataSurat['sumber_anggaran'] ?? 'DIPA',
                    'mak' => $dataSurat['mak'] ?? null,
                    'menimbang' => $dataSurat['menimbang'] ?? null,
                    'tugas' => $dataSurat['tugas'],
                    'tujuan' => $dataSurat['tujuan'] ?? null,
                    'tempat_berangkat' => $dataSurat['tempat_berangkat'] ?? 'BPS Kota Lubuklinggau',
                    'tempat_kembali' => $dataSurat['tempat_kembali'] ?? 'BPS Kota Lubuklinggau',
                    'angkutan' => $dataSurat['angkutan'] ?? null,
                    'tanggal_mulai' => $dataSurat['tanggal_mulai'] ?? null,
                    'tanggal_selesai' => $dataSurat['tanggal_selesai'] ?? null,
                    'lembar_visum' => $dataSurat['lembar_visum'] ?? null,
                ]);
                $createdIds[] = $primarySuratTugas->id;

                foreach ($pegawaiList as $p) {
                    $urutSpd = null;
                    $nomorSpd = null;
                    if ($terbitkanSpd) {
                        $urutSpd = $this->nextSequence('SPD', $tahun);
                        $nomorSpd = $this->formatSpd($urutSpd, $kodeArsip, $tahun);
                        $spdNumbers[] = $nomorSpd;
                    }

                    SuratTugasPeserta::query()->create([
                        'surat_tugas_id' => $primarySuratTugas->id,
                        'user_id' => $p['user_id'] ?? null,
                        'nama_mitra' => $p['nama_mitra'] ?? null,
                        'nip' => $p['nip'] ?? null,
                        'golongan' => $p['golongan'] ?? null,
                        'jabatan' => $p['jabatan'] ?? null,
                        'nomor_spd' => $nomorSpd,
                        'nomor_urut_spd' => $urutSpd,
                    ]);
                }

                AuditLog::record(
                    'TERBITKAN_SURAT_TUGAS',
                    'surat_tugas',
                    $primarySuratTugas->id,
                    [
                        'nomor_surat_tugas' => $suratKeluar->nomor_lengkap,
                        'jumlah_pegawai' => count($pegawaiList),
                        'nomor_spd' => $spdNumbers,
                    ],
                    $userId,
                    $ip
                );
            }

            // Setiap Mitra dibuatkan baris surat_tugas & nomor Surat Tugas terpisah (tanpa SPD)
            foreach ($mitraList as $m) {
                $tglMitra = ! empty($m['tanggal_surat']) ? Carbon::parse($m['tanggal_surat']) : $tanggalSurat;
                $tahunMitra = (int) $tglMitra->year;
                $this->ensureSequenceRow('SURAT_TUGAS', $tahunMitra);
                $this->ensureSequenceRow('SURAT_BERSAMA', $tahunMitra);

                $tugasMitra = filled($m['tugas'] ?? null) ? $m['tugas'] : ($dataSurat['tugas'] ?? '-');
                $tujuanMitra = filled($m['tujuan'] ?? null) ? $m['tujuan'] : ($dataSurat['tujuan'] ?? null);

                $urutStMitra = $this->nextSequence('SURAT_BERSAMA', $tahunMitra);
                $nomorStMitra = $this->formatNomor('Surat Tugas', $urutStMitra, $kodeArsip, $tahunMitra);

                $suratKeluarMitra = SuratKeluar::query()->create([
                    'jenis' => 'Surat Tugas',
                    'jenis_urutan' => 'SURAT_BERSAMA',
                    'tahun' => $tahunMitra,
                    'nomor_urut' => $urutStMitra,
                    'nomor_lengkap' => $nomorStMitra,
                    'tanggal_surat' => $tglMitra->toDateString(),
                    'alamat_tujuan' => $tujuanMitra,
                    'perihal' => $tugasMitra,
                    'kode_arsip' => $kodeArsip,
                    'penyusun_id' => $userId,
                    'status' => SuratKeluar::STATUS_DRAF_NOMOR,
                ]);

                $noUrutMitra = $this->nextSequence('SURAT_TUGAS', $tahunMitra);
                $stMitra = SuratTugas::query()->create([
                    'no_urut' => $noUrutMitra,
                    'surat_keluar_id' => $suratKeluarMitra->id,
                    'tanggal_surat' => $tglMitra->toDateString(),
                    'jenis' => $dataSurat['jenis'],
                    'sumber_anggaran' => $dataSurat['sumber_anggaran'] ?? 'DIPA',
                    'mak' => $dataSurat['mak'] ?? null,
                    'menimbang' => filled($m['menimbang'] ?? null) ? $m['menimbang'] : ($dataSurat['menimbang'] ?? null),
                    'tugas' => $tugasMitra,
                    'tujuan' => $tujuanMitra,
                    'tempat_berangkat' => $dataSurat['tempat_berangkat'] ?? 'BPS Kota Lubuklinggau',
                    'tempat_kembali' => $dataSurat['tempat_kembali'] ?? 'BPS Kota Lubuklinggau',
                    'angkutan' => $dataSurat['angkutan'] ?? null,
                    'tanggal_mulai' => $dataSurat['tanggal_mulai'] ?? $tglMitra->toDateString(),
                    'tanggal_selesai' => $dataSurat['tanggal_selesai'] ?? $tglMitra->toDateString(),
                    'lembar_visum' => $dataSurat['lembar_visum'] ?? null,
                ]);
                $createdIds[] = $stMitra->id;

                SuratTugasPeserta::query()->create([
                    'surat_tugas_id' => $stMitra->id,
                    'user_id' => null,
                    'nama_mitra' => $m['nama_mitra'] ?? null,
                    'nip' => null,
                    'golongan' => $m['golongan'] ?? null,
                    'jabatan' => $m['jabatan'] ?? 'Mitra Statistik',
                    'nomor_spd' => null,
                    'nomor_urut_spd' => null,
                ]);

                AuditLog::record(
                    'CATAT_TUGAS_MITRA',
                    'surat_tugas',
                    $stMitra->id,
                    [
                        'nama_mitra' => $m['nama_mitra'] ?? '-',
                        'nomor_surat_tugas' => $nomorStMitra,
                    ],
                    $userId,
                    $ip
                );

                $primarySuratTugas ??= $stMitra;
            }

            $result = $primarySuratTugas->load(['suratKeluar', 'peserta.user']);
            $result->setAttribute('batch_surat_tugas_ids', $createdIds);

            return $result;
        }, 3);
    }

    public function catatSuratMasuk(array $data, int $userId, ?string $ip = null): SuratMasuk
    {
        $tanggalDiterima = isset($data['tanggal_diterima']) ? Carbon::parse($data['tanggal_diterima']) : now();
        $tahun = (int) ($data['tahun'] ?? $tanggalDiterima->year);

        $this->ensureSequenceRow('SURAT_BERSAMA', $tahun);

        return DB::transaction(function () use ($data, $tanggalDiterima, $tahun, $userId, $ip) {
            $noAgenda = $this->nextSequence('SURAT_BERSAMA', $tahun);

            $surat = SuratMasuk::query()->create([
                'tahun' => $tahun,
                'no_agenda' => $noAgenda,
                'nomor_surat_pengirim' => $data['nomor_surat_pengirim'] ?? null,
                'tanggal_surat' => $data['tanggal_surat'] ?? null,
                'tanggal_diterima' => $tanggalDiterima->toDateString(),
                'nama_penerima' => $data['nama_penerima'] ?? null,
                'pengirim' => $data['pengirim'] ?? null,
                'kategori' => $data['kategori'] ?? 'Lainnya',
                'perihal' => $data['perihal'],
                'kode_arsip' => $data['kode_arsip'] ?? null,
                'file_scan' => $data['file_scan'] ?? null,
                'status' => SuratMasuk::STATUS_BARU,
                'pencatat_id' => $userId,
            ]);

            AuditLog::record(
                'CATAT_SURAT_MASUK',
                'surat_masuk',
                $surat->id,
                [
                    'no_agenda' => $noAgenda,
                    'tahun' => $tahun,
                    'nomor_surat_pengirim' => $surat->nomor_surat_pengirim,
                ],
                $userId,
                $ip
            );

            return $surat;
        }, 3);
    }

    public function voidSuratKeluar(SuratKeluar $surat, string $alasan, int $userId, ?string $ip = null): SuratKeluar
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw new InvalidArgumentException('Alasan VOID wajib diisi.');
        }

        if ($surat->status === SuratKeluar::STATUS_VOID) {
            throw new InvalidArgumentException('Surat ini sudah berstatus VOID.');
        }

        return DB::transaction(function () use ($surat, $alasan, $userId, $ip) {
            $surat->update([
                'status' => SuratKeluar::STATUS_VOID,
                'alasan_void' => $alasan,
                'void_by' => $userId,
                'void_at' => now(),
            ]);

            AuditLog::record(
                'VOID_SURAT_KELUAR',
                'surat_keluar',
                $surat->id,
                [
                    'nomor_lengkap' => $surat->nomor_lengkap,
                    'alasan_void' => $alasan,
                ],
                $userId,
                $ip
            );

            return $surat->fresh();
        }, 3);
    }

    private function ensureSequenceRow(string $jenisUrutan, int $tahun): void
    {
        DB::table('urutan_nomor')->insertOrIgnore([
            'jenis_urutan' => $jenisUrutan,
            'tahun' => $tahun,
            'nomor_terakhir' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function nextSequence(string $jenisUrutan, int $tahun): int
    {
        $row = DB::table('urutan_nomor')
            ->where('jenis_urutan', $jenisUrutan)
            ->where('tahun', $tahun)
            ->lockForUpdate()
            ->first();

        if (! $row) {
            $this->ensureSequenceRow($jenisUrutan, $tahun);
            $row = DB::table('urutan_nomor')
                ->where('jenis_urutan', $jenisUrutan)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();
        }

        $next = ((int) $row->nomor_terakhir) + 1;

        DB::table('urutan_nomor')
            ->where('jenis_urutan', $jenisUrutan)
            ->where('tahun', $tahun)
            ->update([
                'nomor_terakhir' => $next,
                'updated_at' => now(),
            ]);

        return $next;
    }

    public function formatNomor(string $jenis, int $urut, string $kodeArsip, int $tahun): string
    {
        $satker = Pengaturan::getValue('kode_satker', '16740');
        $digit = max(1, (int) Pengaturan::getValue('digit_urut', '3'));
        $urutStr = str_pad((string) $urut, $digit, '0', STR_PAD_LEFT);

        return $this->applyTemplate($this->getTemplateForJenis($jenis), $urutStr, $satker, $kodeArsip, $tahun);
    }

    public function formatSpd(int $urut, string $kodeArsip, int $tahun): string
    {
        $satker = Pengaturan::getValue('kode_satker', '16740');
        $digit = max(1, (int) Pengaturan::getValue('digit_urut', '3'));
        $urutStr = str_pad((string) $urut, $digit, '0', STR_PAD_LEFT);
        $template = Pengaturan::getValue('format_spd', '{urut}/{satker}/SPD/{kode_arsip}/{tahun}');

        return $this->applyTemplate($template, $urutStr, $satker, $kodeArsip, $tahun);
    }

    private function getTemplateForJenis(string $jenis): string
    {
        return match ($jenis) {
            'Nota Dinas' => Pengaturan::getValue('format_nota_dinas', 'ND-{urut}/{satker}/{kode_arsip}/{tahun}'),
            'Surat Keputusan (SK)' => Pengaturan::getValue('format_sk', 'SK-{urut}/{satker}/{kode_arsip}/{tahun}'),
            'BAST' => Pengaturan::getValue('format_bast', 'BAST-{urut}/{satker}/{kode_arsip}/{tahun}'),
            default => Pengaturan::getValue('format_surat_keluar', 'B-{urut}/{satker}/{kode_arsip}/{tahun}'),
        };
    }

    private function applyTemplate(string $template, string $urutStr, string $satker, string $kodeArsip, int $tahun): string
    {
        return str_replace(
            ['{urut}', '{satker}', '{kode_arsip}', '{tahun}'],
            [$urutStr, $satker, $kodeArsip, (string) $tahun],
            $template
        );
    }
}
