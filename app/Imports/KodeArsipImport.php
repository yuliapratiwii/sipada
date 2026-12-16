<?php

namespace App\Imports;

use App\Models\KodeArsip;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class KodeArsipImport implements ToCollection
{
    public int $imported = 0;

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $arr = $row->values()->toArray();
            $kategori = trim((string) ($arr[0] ?? ''));
            $kode = trim((string) ($arr[1] ?? ''));
            $uraian = trim((string) ($arr[2] ?? ''));

            // Support format 2 kolom (kode, uraian) atau 3 kolom (kategori, kode, uraian)
            if ($uraian === '' && preg_match('/^[A-Z]{2}\.\d{3}$/', $kategori) && $kode !== '') {
                $uraian = $kode;
                $kode = $kategori;
                $kategori = substr($kode, 0, 2);
            }

            if (! preg_match('/^[A-Z]{2}\.\d{3}$/', $kode) || $uraian === '') {
                continue;
            }

            KodeArsip::query()->updateOrCreate(
                ['kode' => $kode],
                [
                    'uraian' => $uraian,
                    'kategori' => $kategori !== '' ? $kategori : substr($kode, 0, 2),
                    'aktif' => true,
                ]
            );
            $this->imported++;
        }
    }
}
