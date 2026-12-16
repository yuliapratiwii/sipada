<?php

namespace App\Exports;

use App\Models\SuratKeluar;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SuratKeluarExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?int $tahun = null,
        private readonly ?int $bulan = null,
        private readonly ?string $jenis = null,
        private readonly ?string $kodeArsip = null,
        private readonly ?string $status = null,
        private readonly ?string $search = null,
    ) {}

    public function query(): Builder
    {
        return SuratKeluar::query()
            ->with('penyusun')
            ->when($this->tahun, fn (Builder $q, int $y) => $q->where('tahun', $y))
            ->when($this->bulan, fn (Builder $q, int $m) => $q->whereMonth('tanggal_surat', $m))
            ->when($this->jenis, fn (Builder $q, string $v) => $q->where('jenis', $v))
            ->when($this->kodeArsip, fn (Builder $q, string $v) => $q->where('kode_arsip', $v))
            ->when($this->status, fn (Builder $q, string $v) => $q->where('status', $v))
            ->when($this->search, function (Builder $q, string $s) {
                $q->where(function (Builder $sub) use ($s) {
                    $sub->where('nomor_lengkap', 'like', "%{$s}%")
                        ->orWhere('alamat_tujuan', 'like', "%{$s}%")
                        ->orWhere('perihal', 'like', "%{$s}%")
                        ->orWhere('penyusun_nama', 'like', "%{$s}%");
                });
            })
            ->orderByDesc('id');
    }

    public function headings(): array
    {
        return [
            'Nomor Surat',
            'Jenis Surat',
            'Tanggal Surat',
            'Alamat / Tujuan',
            'Perihal',
            'Kode Arsip',
            'Penyusun',
            'Status',
            'Alasan VOID',
        ];
    }

    /**
     * @param SuratKeluar $row
     */
    public function map($row): array
    {
        return [
            $row->nomor_lengkap,
            $row->jenis,
            $row->tanggal_surat?->format('d/m/Y') ?? '-',
            $row->alamat_tujuan ?? '-',
            $row->perihal,
            $row->kode_arsip ?? '-',
            $row->penyusun_nama ?? $row->penyusun?->name ?? '-',
            $row->status,
            $row->alasan_void ?? '',
        ];
    }
}
