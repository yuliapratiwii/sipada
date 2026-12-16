<?php

namespace App\Filament\Pages;

use App\Filament\Resources\SuratKeluarResource;
use App\Filament\Resources\SuratMasukResource;
use App\Filament\Widgets\AktivitasTerakhirTable;
use App\Filament\Widgets\SipadaStatsOverview;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dashboard';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ambil_nomor')
                ->label('Ambil Nomor')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->color('primary')
                ->url(fn () => SuratKeluarResource::getUrl('create'))
                ->visible(fn () => auth()->user()?->can('create', SuratKeluar::class) ?? false),

            Action::make('catat_surat_masuk')
                ->label('Catat Surat Masuk')
                ->icon(Heroicon::OutlinedInboxArrowDown)
                ->color('gray')
                ->url(fn () => SuratMasukResource::getUrl('create'))
                ->visible(fn () => auth()->user()?->can('create', SuratMasuk::class) ?? false),
        ];
    }

    public function getWidgets(): array
    {
        return [
            SipadaStatsOverview::class,
            AktivitasTerakhirTable::class,
        ];
    }
}
