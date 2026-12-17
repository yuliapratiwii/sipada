<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PegawaiExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    private int $no = 0;

    public function query(): Builder
    {
        return User::query()->with('roles')->orderBy('name');
    }

    public function headings(): array
    {
        return [
            'No.',
            'Nama',
            'NIP',
            'Email',
            'Jabatan',
            'Golongan',
            'Peran',
            'Status',
        ];
    }

    /**
     * @param User $row
     */
    public function map($row): array
    {
        $this->no++;

        return [
            $this->no,
            $row->name,
            $row->nip ? "'" . $row->nip : '-',
            $row->email,
            $row->jabatan ?? '-',
            $row->golongan ?? '-',
            $row->roles->pluck('name')->implode(', ') ?: '-',
            $row->aktif ? 'Aktif' : 'Nonaktif',
        ];
    }
}
