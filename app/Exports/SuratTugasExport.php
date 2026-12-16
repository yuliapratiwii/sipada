<?php

namespace App\Exports;

use App\Models\SuratTugasPeserta;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SuratTugasExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?string $jenis = null,
        private readonly ?int $tahun = null,
        private readonly ?string $search = null,
        private readonly ?int $bulan = null,
        private readonly ?string $sumberAnggaran = null,
        private readonly ?string $statusSpd = null,
    ) {}

    public function query(): Builder
    {
        return SuratTugasPeserta::query()
            ->with(['suratTugas.suratKeluar', 'user'])
            ->when($this->jenis, fn (Builder $q, string $v) => $q->whereHas('suratTugas', fn (Builder $st) => $st->where('jenis', $v)))
            ->when($this->sumberAnggaran, fn (Builder $q, string $v) => $q->whereHas('suratTugas', fn (Builder $st) => $st->where('sumber_anggaran', $v)))
            ->when($this->bulan, fn (Builder $q, int $m) => $q->whereHas('suratTugas', fn (Builder $st) => $st->whereMonth('tanggal_surat', $m)))
            ->when($this->statusSpd === 'ADA', fn (Builder $q) => $q->whereNotNull('nomor_spd'))
            ->when($this->statusSpd === 'TANPA', fn (Builder $q) => $q->whereNull('nomor_spd'))
            ->when($this->tahun, fn (Builder $q, int $y) => $q->whereHas('suratTugas', fn (Builder $st) => $st
                ->whereHas('suratKeluar', fn (Builder $sk) => $sk->where('tahun', $y))
                ->orWhereYear('tanggal_surat', $y)))
            ->when($this->search, function (Builder $q, string $s) {
                $q->where(function (Builder $sub) use ($s) {
                    $sub->where('nama_mitra', 'like', "%{$s}%")
                        ->orWhere('nomor_spd', 'like', "%{$s}%")
                        ->orWhereHas('suratTugas', fn (Builder $st) => $st->where('tugas', 'like', "%{$s}%"));
                });
            })
            ->orderByDesc('id');
    }

    public function headings(): array
    {
        return [
            'No. Urut',
            'No. Surat Tugas',
            'Nama',
            'NIP',
            'Jabatan',
            'No. SPD',
            'Tanggal Surat',
            'Jenis Surat Tugas',
            'Sumber Anggaran',
            'MAK',
            'Tugas',
            'Tujuan',
            'Tanggal Mulai',
            'Tanggal Selesai',
        ];
    }

    /**
     * @param SuratTugasPeserta $row
     */
    public function map($row): array
    {
        $st = $row->suratTugas;
        $tglSurat = $st?->suratKeluar?->tanggal_surat ?? $st?->tanggal_surat;

        return [
            $st?->no_urut ?? $row->surat_tugas_id,
            $st?->suratKeluar?->nomor_lengkap ?? 'Tanpa Nomor (Mitra)',
            $row->nama_lengkap,
            $row->nip ?? '-',
            $row->jabatan ?? '-',
            $row->nomor_spd ?? 'Tanpa SPD (Mitra)',
            $tglSurat?->format('d/m/Y') ?? '-',
            $st?->jenis ?? '-',
            $st?->sumber_anggaran ?? '-',
            $st?->mak ?? '-',
            $st?->tugas ?? '-',
            $st?->tujuan ?? '-',
            $st?->tanggal_mulai?->format('d/m/Y') ?? '-',
            $st?->tanggal_selesai?->format('d/m/Y') ?? '-',
        ];
    }
}
