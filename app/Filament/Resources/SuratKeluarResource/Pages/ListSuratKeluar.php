<?php

namespace App\Filament\Resources\SuratKeluarResource\Pages;

use App\Exports\SuratKeluarExport;
use App\Filament\Resources\SuratKeluarResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class ListSuratKeluar extends ListRecords
{
    protected static string $resource = SuratKeluarResource::class;

    public function mount(): void
    {
        parent::mount();

        if (request()->query('status') === \App\Models\SuratKeluar::STATUS_VOID) {
            $this->tableFilters['status']['value'] = \App\Models\SuratKeluar::STATUS_VOID;
            $this->tableDeferredFilters['status']['value'] = \App\Models\SuratKeluar::STATUS_VOID;
        }
        if ($bulan = request()->query('bulan')) {
            $this->tableFilters['bulan']['value'] = (int) $bulan;
            $this->tableDeferredFilters['bulan']['value'] = (int) $bulan;
        }
        if ($tahun = request()->query('tahun')) {
            $this->tableFilters['tahun']['value'] = (int) $tahun;
            $this->tableDeferredFilters['tahun']['value'] = (int) $tahun;
        }
    }

    protected function makeExport(): SuratKeluarExport
    {
        $f = $this->tableFilters ?? [];
        $tahun = isset($f['tahun']['value']) && $f['tahun']['value'] !== '' ? (int) $f['tahun']['value'] : null;
        $bulan = isset($f['bulan']['value']) && $f['bulan']['value'] !== '' ? (int) $f['bulan']['value'] : null;
        $jenis = $f['jenis']['value'] ?? null;
        $kodeArsip = $f['kode_arsip']['value'] ?? null;
        $status = $f['status']['value'] ?? null;
        $search = $this->tableSearch ?: null;

        return new SuratKeluarExport($tahun, $bulan, $jenis, $kodeArsip, $status, $search);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_xlsx')
                ->label('Unduh XLSX')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('success')
                ->action(fn () => Excel::download(
                    $this->makeExport(),
                    'Surat_Keluar_' . now()->format('Ymd_His') . '.xlsx',
                    ExcelWriter::XLSX
                )),

            Action::make('export_csv')
                ->label('Unduh CSV')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->action(fn () => Excel::download(
                    $this->makeExport(),
                    'Surat_Keluar_' . now()->format('Ymd_His') . '.csv',
                    ExcelWriter::CSV
                )),

            CreateAction::make()->label('Ambil Nomor Baru'),
        ];
    }
}
