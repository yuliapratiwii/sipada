<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuratTugas extends Model
{
    protected $table = 'surat_tugas';

    public const JENIS_LIST = [
        'Perjadin Organik Dalam Kota' => 'Perjadin Organik Dalam Kota',
        'Perjadin Organik Luar Kota' => 'Perjadin Organik Luar Kota',
        'Honor' => 'Honor',
        'Translok' => 'Translok',
        'Lainnya (Tidak Dibayar)' => 'Lainnya (Tidak Dibayar)',
    ];

    public const SUMBER_ANGGARAN_LIST = [
        'DIPA' => 'DIPA',
        'Bukan DIPA' => 'Bukan DIPA',
    ];

    protected $fillable = [
        'no_urut',
        'surat_keluar_id',
        'tanggal_surat',
        'jenis',
        'sumber_anggaran',
        'mak',
        'menimbang',
        'tugas',
        'tujuan',
        'tempat_berangkat',
        'tempat_kembali',
        'angkutan',
        'tanggal_mulai',
        'tanggal_selesai',
        'lembar_visum',
    ];

    protected function casts(): array
    {
        return [
            'no_urut' => 'integer',
            'tanggal_surat' => 'date',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function suratKeluar(): BelongsTo
    {
        return $this->belongsTo(SuratKeluar::class, 'surat_keluar_id');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(SuratTugasPeserta::class, 'surat_tugas_id');
    }
}
