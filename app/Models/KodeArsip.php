<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KodeArsip extends Model
{
    protected $table = 'kode_arsip';

    protected $fillable = [
        'kode',
        'uraian',
        'kategori',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }
}
