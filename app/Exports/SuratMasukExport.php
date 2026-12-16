<?php

namespace App\Exports;

use App\Models\SuratMasuk;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SuratMasukExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?int $tahun = null,
        private readonly ?int $bulan = null,
        private readonly ?string $kategori = null,
        private readonly ?string $kodeArsip = null,
        private readonly ?string $status = null,
        private readonly ?string $search = null,
    ) {}

    public function query(): Builder
    {
        return SuratMasuk::query()
            ->when($this->tahun, fn (Builder $q, int $y) => $q->where('tahun', $y))
            ->when($this->bulan, fn (Builder $q, int $m) => $q->whereMonth('tanggal_diterima', $m))
            ->when($this->kategori, fn (Builder $q, string $v) => $q->where('kategori', $v))
            ->when($this->kodeArsip, fn (Builder $q, string $v) => $q->where('kode_arsip', $v))
            ->when($this->status, fn (Builder $q, string $v) => $q->where('status', $v))
            ->when($this->search, function (Builder $q, string $s) {
                $q->where(function (Builder $sub) use ($s) {
                    $sub->where('nomor_surat_pengirim', 'like', "%{$s}%")
                        ->orWhere('pengirim', 'like', "%{$s}%")
                        ->orWhere('perihal', 'like', "%{$s}%");
                });
            })
            ->orderByDesc('id');
    }

    public function headings(): array
    {
        return [
            'No. Agenda',
            'Tahun',
            'Nomor Surat Pengirim',
            'Tanggal Surat',
            'Tanggal Diterima',
            'Pengirim',
            'Nama Penerima',
            'Kategori',
            'Perihal',
            'Kode Arsip',
            'Status',
        ];
    }

    /**
     * @param SuratMasuk $row
     */
    public function map($row): array
    {
        return [
            $row->no_agenda,
            $row->tahun,
            $row->nomor_surat_pengirim ?? '-',
            $row->tanggal_surat?->format('d/m/Y') ?? '-',
            $row->tanggal_diterima?->format('d/m/Y') ?? '-',
            $row->pengirim ?? '-',
            $row->nama_penerima ?? '-',
            $row->kategori,
            $row->perihal,
            $row->kode_arsip ?? '-',
            $row->status,
        ];
    }
}
