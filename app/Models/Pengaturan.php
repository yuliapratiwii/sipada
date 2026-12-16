<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'kunci',
        'nilai',
        'keterangan',
    ];

    public static function getValue(string $kunci, ?string $default = null): ?string
    {
        $row = static::query()->where('kunci', $kunci)->first();

        return $row?->nilai ?? $default;
    }

    public static function setValue(string $kunci, ?string $nilai, ?string $keterangan = null): void
    {
        static::query()->updateOrCreate(
            ['kunci' => $kunci],
            array_filter([
                'nilai' => $nilai,
                'keterangan' => $keterangan,
            ], fn ($v) => $v !== null)
        );
    }
}
