<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SuratKeluar extends Model
{
    protected $table = 'surat_keluar';

    public const STATUS_DRAF_NOMOR = 'DRAF_NOMOR';
    public const STATUS_MENUNGGU_TTD = 'MENUNGGU_TTD';
    public const STATUS_DITANDATANGANI = 'DITANDATANGANI';
    public const STATUS_TERKIRIM = 'TERKIRIM';
    public const STATUS_VOID = 'VOID';

    public const JENIS_LIST = [
        'Surat Undangan' => 'Surat Undangan',
        'Surat Permohonan' => 'Surat Permohonan',
        'Surat Peminjaman' => 'Surat Peminjaman',
        'Nota Dinas' => 'Nota Dinas',
        'Surat Keputusan (SK)' => 'Surat Keputusan (SK)',
        'BAST' => 'BAST',
        'Surat Tugas' => 'Surat Tugas',
        'Lainnya' => 'Lainnya',
    ];

    public const JENIS_DENGAN_TEMPLATE = [
        'Surat Undangan',
        'Surat Permohonan',
        'Surat Peminjaman',
        'Nota Dinas',
        'Lainnya',
    ];

    public static function hasDokumenTemplate(?string $jenis): bool
    {
        return in_array($jenis, self::JENIS_DENGAN_TEMPLATE, true);
    }

    protected $fillable = [
        'jenis',
        'jenis_urutan',
        'tahun',
        'nomor_urut',
        'nomor_lengkap',
        'tanggal_surat',
        'alamat_tujuan',
        'tempat_tujuan',
        'perihal',
        'sifat',
        'lampiran',
        'isi_surat',
        'penandatangan_jabatan',
        'penandatangan_nama',
        'tembusan',
        'kode_arsip',
        'tanggal_kegiatan',
        'penyusun_id',
        'penyusun_nama',
        'status',
        'alasan_void',
        'void_by',
        'void_at',
        'ditandatangani_oleh',
        'ditandatangani_at',
        'file_scan',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'nomor_urut' => 'integer',
            'tanggal_surat' => 'date',
            'void_at' => 'datetime',
            'ditandatangani_at' => 'datetime',
        ];
    }

    public function penyusun(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyusun_id');
    }

    public function voidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'void_by');
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditandatangani_oleh');
    }

    public function suratTugas(): HasOne
    {
        return $this->hasOne(SuratTugas::class, 'surat_keluar_id');
    }

    public static function defaultIsiUntukJenis(?string $jenis): string
    {
        return match ($jenis) {
            'Surat Undangan' => "Dengan hormat,\n\nSehubungan dengan akan dilaksanakannya kegiatan dimaksud, bersama ini kami mengundang Bapak/Ibu untuk berkenan hadir pada:\n\nHari / Tanggal : ...\nWaktu          : ... WIB s.d. selesai\nTempat         : ...\nAcara          : ...",
            'Surat Permohonan' => "Dengan hormat,\n\nSehubungan dengan pelaksanaan kegiatan statistik pada BPS Kota Lubuklinggau, bersama ini kami mengajukan permohonan ...",
            'Surat Peminjaman' => "Dengan hormat,\n\nSehubungan dengan akan dilaksanakannya kegiatan ..., bersama ini kami mengajukan permohonan peminjaman ... pada tanggal ...",
            'Nota Dinas' => "Menindaklanjuti ..., bersama ini disampaikan beberapa hal sebagai berikut:\n\n1. ...\n2. ...\n\nDemikian disampaikan, terima kasih atas perhatian dan kerja samanya.",
            default => "Dengan hormat,\n\nSehubungan dengan ..., bersama ini kami sampaikan bahwa ...",
        };
    }
}
