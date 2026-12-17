<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Exports\PegawaiExport;
use App\Filament\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_xlsx')
                ->label('Unduh XLSX')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('success')
                ->action(fn () => Excel::download(
                    new PegawaiExport(),
                    'Data_Pegawai_' . now()->format('Ymd_His') . '.xlsx',
                    ExcelWriter::XLSX
                )),

            Action::make('export_csv')
                ->label('Unduh CSV')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('gray')
                ->action(fn () => Excel::download(
                    new PegawaiExport(),
                    'Data_Pegawai_' . now()->format('Ymd_His') . '.csv',
                    ExcelWriter::CSV
                )),

            CreateAction::make()->label('Tambah Pegawai'),
        ];
    }
}
