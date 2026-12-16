<?php

namespace App\Exports;

use App\Models\Pengaturan;
use App\Models\RegisterSurat;
use App\Models\SuratMasuk;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class DaftarSuratExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    private int $rowNumber = 0;

    private string $kodeSatker;

    public function __construct(
        private readonly ?string $arah = null,
        private readonly ?string $jenis = null,
        private readonly ?int $bulan = null,
        private readonly ?int $tahun = null,
        private readonly ?string $kodeArsip = null,
        private readonly ?string $penyusun = null,
        private readonly ?string $search = null,
        private readonly ?string $status = null,
    ) {
        $this->kodeSatker = Pengaturan::getValue('kode_satker', '16740') ?? '16740';
    }

    public function query(): Builder
    {
        return RegisterSurat::query()
            ->when($this->arah, fn (Builder $q, string $v) => $q->where('arah', $v))
            ->when($this->jenis, fn (Builder $q, string $v) => $q->where('jenis', $v))
            ->when($this->bulan, fn (Builder $q, int $v) => $q->whereMonth('tanggal_surat', $v))
            ->when($this->tahun, fn (Builder $q, int $v) => $q->where('tahun', $v))
            ->when($this->kodeArsip, fn (Builder $q, string $v) => $q->where('kode_arsip', $v))
            ->when($this->status, fn (Builder $q, string $v) => $q->where('status', $v))
            ->when($this->penyusun, fn (Builder $q, string $v) => $q->where('penyusun_nama', 'like', "%{$v}%"))
            ->when($this->search, function (Builder $q, string $s) {
                $q->where(function (Builder $sub) use ($s) {
                    $sub->where('nomor_utama', 'like', "%{$s}%")
                        ->orWhere('nomor_pengirim', 'like', "%{$s}%")
                        ->orWhere('perihal', 'like', "%{$s}%")
                        ->orWhere('pihak_terkait', 'like', "%{$s}%");
                });
            })
            ->orderByDesc('tanggal_surat')
            ->orderByDesc('sumber_id');
    }

    public function headings(): array
    {
        return [
            [
                'No.',
                'Surat Masuk', '', '', '', '',
                'Surat Keluar', '', '', '', '', '', '',
                'Nomor Surat Keluar / Status',
            ],
            [
                'No.',
                'Nomor Tanggal Surat',
                'Tanggal Surat Diterima',
                'Nama Penerima',
                'Pengirim Surat',
                'Isi Surat',
                'Tanggal Surat',
                'Alamat Surat',
                'Isi Surat',
                'Tanggal Kegiatan (Khusus Briefing/ Pelatihan/ dan sejenisnya)',
                'Nama Penyusun Surat',
                'Kode Arsip',
                'Kode Pengesahan',
                'Nomor Surat Keluar / Status',
            ],
        ];
    }

    /**
     * @param RegisterSurat $row
     */
    public function map($row): array
    {
        $this->rowNumber++;

        if ($row->arah === 'MASUK') {
            $sm = SuratMasuk::query()->find($row->sumber_id);

            return [
                $this->rowNumber,
                $sm?->nomor_surat_pengirim ?? $row->nomor_pengirim ?? '-',
                $sm?->tanggal_diterima?->format('d/m/Y') ?? $row->tanggal_surat?->format('d/m/Y') ?? '-',
                $sm?->nama_penerima ?? $row->penyusun_nama ?? '-',
                $sm?->pengirim ?? $row->pihak_terkait ?? '-',
                $sm?->perihal ?? $row->perihal,
                '', '', '', '', '', '', '',
                'Agenda #' . $row->nomor_utama . ' (' . $row->status . ')',
            ];
        }

        return [
            $this->rowNumber,
            '', '', '', '', '',
            $row->tanggal_surat?->format('d/m/Y') ?? '-',
            $row->pihak_terkait ?? '-',
            $row->perihal,
            '',
            $row->penyusun_nama ?? '-',
            $row->kode_arsip ?? '-',
            $this->kodeSatker,
            $row->nomor_utama . ($row->status === 'VOID' ? ' [VOID]' : ''),
        ];
    }
}
