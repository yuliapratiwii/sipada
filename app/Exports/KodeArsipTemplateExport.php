<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class KodeArsipTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return ['Kategori', 'Kode', 'Uraian'];
    }

    public function array(): array
    {
        return [
            ['VS', 'VS.600', 'Publikasi / Berita Resmi Statistik'],
            ['KP', 'KP.300', 'Pengembangan Pegawai'],
        ];
    }
}
