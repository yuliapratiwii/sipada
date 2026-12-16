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

    protected $fillable = [
        'jenis',
        'jenis_urutan',
        'tahun',
        'nomor_urut',
        'nomor_lengkap',
        'tanggal_surat',
        'alamat_tujuan',
        'perihal',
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
}
