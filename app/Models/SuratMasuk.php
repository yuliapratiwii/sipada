<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SuratMasuk extends Model
{
    protected $table = 'surat_masuk';

    public const STATUS_BARU = 'BARU';
    public const STATUS_DIDISPOSISI = 'DIDISPOSISI';
    public const STATUS_DITINDAKLANJUTI = 'DITINDAKLANJUTI';
    public const STATUS_SELESAI = 'SELESAI';

    public const KATEGORI_LIST = [
        'Undangan Kegiatan' => 'Undangan Kegiatan',
        'Permohonan Data' => 'Permohonan Data',
        'Permohonan Narasumber' => 'Permohonan Narasumber',
        'Surat dari BPS Provinsi' => 'Surat dari BPS Provinsi',
        'Surat dari BPS Kab/Kota Lain' => 'Surat dari BPS Kab/Kota Lain',
        'Lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'tahun',
        'no_agenda',
        'nomor_surat_pengirim',
        'tanggal_surat',
        'tanggal_diterima',
        'nama_penerima',
        'pengirim',
        'kategori',
        'perihal',
        'kode_arsip',
        'file_scan',
        'status',
        'pencatat_id',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'no_agenda' => 'integer',
            'tanggal_surat' => 'date',
            'tanggal_diterima' => 'date',
        ];
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pencatat_id');
    }

    public function disposisi(): HasMany
    {
        return $this->hasMany(Disposisi::class, 'surat_masuk_id');
    }
}
