<?php

namespace App\Filament\Resources\SuratTugasResource\Pages;

use App\Exports\SuratTugasExport;
use App\Filament\Resources\SuratTugasResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class ListSuratTugas extends ListRecords
{
    protected static string $resource = SuratTugasResource::class;

    protected function makeExport(): SuratTugasExport
    {
        $filters = $this->tableFilters ?? [];
        $jenis = $filters['jenis']['value'] ?? null;
        $tahun = isset($filters['tahun']['value']) && $filters['tahun']['value'] !== '' ? (int) $filters['tahun']['value'] : null;
        $bulan = isset($filters['bulan']['value']) && $filters['bulan']['value'] !== '' ? (int) $filters['bulan']['value'] : null;
        $sumber = $filters['sumber_anggaran']['value'] ?? null;
        $statusSpd = $filters['status_spd']['value'] ?? null;
        $search = $this->tableSearch ?: null;

        return new SuratTugasExport($jenis, $tahun, $search, $bulan, $sumber, $statusSpd);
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
                    'Surat_Tugas_SPD_' . now()->format('Ymd_His') . '.xlsx',
                    ExcelWriter::XLSX
                )),

            Action::make('export_csv')
                ->label('Unduh CSV')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->action(fn () => Excel::download(
                    $this->makeExport(),
                    'Surat_Tugas_SPD_' . now()->format('Ymd_His') . '.csv',
                    ExcelWriter::CSV
                )),

            CreateAction::make()->label('Buat Surat Tugas + SPD'),
        ];
    }
}
