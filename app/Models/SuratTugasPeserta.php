<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratTugasPeserta extends Model
{
    protected $table = 'surat_tugas_peserta';

    protected $fillable = [
        'surat_tugas_id',
        'user_id',
        'nama_mitra',
        'nip',
        'golongan',
        'jabatan',
        'nomor_spd',
        'nomor_urut_spd',
    ];

    protected function casts(): array
    {
        return [
            'nomor_urut_spd' => 'integer',
        ];
    }

    public function suratTugas(): BelongsTo
    {
        return $this->belongsTo(SuratTugas::class, 'surat_tugas_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getNamaLengkapAttribute(): string
    {
        return filled($this->nama_mitra) ? $this->nama_mitra : ($this->user?->name ?? '-');
    }
}
