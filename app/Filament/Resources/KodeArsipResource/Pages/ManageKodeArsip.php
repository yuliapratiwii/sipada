<?php

namespace App\Filament\Resources\KodeArsipResource\Pages;

use App\Exports\KodeArsipTemplateExport;
use App\Filament\Resources\KodeArsipResource;
use App\Imports\KodeArsipImport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ManageKodeArsip extends ManageRecords
{
    protected static string $resource = KodeArsipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh_template')
                ->label('Unduh Template Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible(fn () => auth()->user()?->hasAnyRole(['ADMIN_TU', 'PEGAWAI']) ?? false)
                ->action(fn () => Excel::download(new KodeArsipTemplateExport(), 'Template_Kode_Arsip.xlsx')),

            Action::make('impor_excel')
                ->label('Impor dari Excel')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->visible(fn () => auth()->user()?->hasAnyRole(['ADMIN_TU', 'PEGAWAI']) ?? false)
                ->form([
                    FileUpload::make('file')
                        ->label('File Excel (.xlsx / .xls)')
                        ->disk('local')
                        ->directory('temp-imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                        ])
                        ->required(),
                ])
                ->action(function (array $data) {
                    $path = Storage::disk('local')->path($data['file']);
                    $import = new KodeArsipImport();
                    Excel::import($import, $path);
                    Storage::disk('local')->delete($data['file']);

                    Notification::make()
                        ->success()
                        ->title('Impor Kode Arsip Selesai')
                        ->body("{$import->imported} kode arsip berhasil diimpor/diperbarui.")
                        ->send();
                }),

            CreateAction::make()->label('Tambah Kode Arsip'),
        ];
    }
}
