<?php

namespace App\Filament\Resources\SuratMasukResource\Pages;

use App\Exports\SuratMasukExport;
use App\Filament\Resources\SuratMasukResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class ListSuratMasuk extends ListRecords
{
    protected static string $resource = SuratMasukResource::class;

    public function mount(): void
    {
        parent::mount();

        if ($bulan = request()->query('bulan')) {
            $this->tableFilters['bulan']['value'] = (int) $bulan;
            $this->tableDeferredFilters['bulan']['value'] = (int) $bulan;
        }
        if ($tahun = request()->query('tahun')) {
            $this->tableFilters['tahun']['value'] = (int) $tahun;
            $this->tableDeferredFilters['tahun']['value'] = (int) $tahun;
        }
    }

    protected function makeExport(): SuratMasukExport
    {
        $f = $this->tableFilters ?? [];
        $tahun = isset($f['tahun']['value']) && $f['tahun']['value'] !== '' ? (int) $f['tahun']['value'] : null;
        $bulan = isset($f['bulan']['value']) && $f['bulan']['value'] !== '' ? (int) $f['bulan']['value'] : null;
        $kategori = $f['kategori']['value'] ?? null;
        $kodeArsip = $f['kode_arsip']['value'] ?? null;
        $status = $f['status']['value'] ?? null;
        $search = $this->tableSearch ?: null;

        return new SuratMasukExport($tahun, $bulan, $kategori, $kodeArsip, $status, $search);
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
                    'Surat_Masuk_' . now()->format('Ymd_His') . '.xlsx',
                    ExcelWriter::XLSX
                )),

            Action::make('export_csv')
                ->label('Unduh CSV')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->action(fn () => Excel::download(
                    $this->makeExport(),
                    'Surat_Masuk_' . now()->format('Ymd_His') . '.csv',
                    ExcelWriter::CSV
                )),

            CreateAction::make()->label('Catat Surat Masuk'),
        ];
    }
}
