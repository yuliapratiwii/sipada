<?php

namespace App\Filament\Resources\RegisterSuratResource\Pages;

use App\Exports\DaftarSuratExport;
use App\Filament\Resources\RegisterSuratResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class ListRegisterSurat extends ListRecords
{
    protected static string $resource = RegisterSuratResource::class;

    protected function makeExport(): DaftarSuratExport
    {
        $filters = $this->tableFilters ?? [];
        $arah = $filters['arah']['value'] ?? null;
        $jenis = $filters['jenis']['value'] ?? null;
        $bulan = isset($filters['bulan']['value']) && $filters['bulan']['value'] !== '' ? (int) $filters['bulan']['value'] : null;
        $tahun = isset($filters['tahun']['value']) && $filters['tahun']['value'] !== '' ? (int) $filters['tahun']['value'] : null;
        $kodeArsip = $filters['kode_arsip']['value'] ?? null;
        $status = $filters['status']['value'] ?? null;
        $search = $this->tableSearch ?: null;

        return new DaftarSuratExport($arah, $jenis, $bulan, $tahun, $kodeArsip, null, $search, $status);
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
                    'Register_Surat_' . now()->format('Ymd_His') . '.xlsx',
                    ExcelWriter::XLSX
                )),

            Action::make('export_csv')
                ->label('Unduh CSV')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->action(fn () => Excel::download(
                    $this->makeExport(),
                    'Register_Surat_' . now()->format('Ymd_His') . '.csv',
                    ExcelWriter::CSV
                )),
        ];
    }
}
