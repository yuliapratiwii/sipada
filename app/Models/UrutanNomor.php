<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UrutanNomor extends Model
{
    protected $table = 'urutan_nomor';

    public $incrementing = false;

    protected $primaryKey = ['jenis_urutan', 'tahun'];

    protected $keyType = 'string';

    protected $fillable = [
        'jenis_urutan',
        'tahun',
        'nomor_terakhir',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'nomor_terakhir' => 'integer',
        ];
    }
}
