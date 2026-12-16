<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\SuratKeluarResource;
use App\Filament\Resources\SuratMasukResource;
use App\Models\Pengaturan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\UrutanNomor;
use Illuminate\Support\HtmlString;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SipadaStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $tahun = (int) Pengaturan::getValue('tahun_aktif', (string) now()->year);
        $urut = UrutanNomor::query()
            ->where('jenis_urutan', 'SURAT_BERSAMA')
            ->where('tahun', $tahun)
            ->value('nomor_terakhir') ?? 0;

        $suratTerakhir = SuratKeluar::query()
            ->where('tahun', $tahun)
            ->where('jenis_urutan', 'SURAT_BERSAMA')
            ->where('nomor_urut', '>', 0)
            ->orderByDesc('nomor_urut')
            ->first();

        $masukBulanIni = SuratMasuk::query()
            ->where('tahun', now()->year)
            ->whereMonth('tanggal_diterima', now()->month)
            ->count();

        $keluarBulanIni = SuratKeluar::query()
            ->where('tahun', now()->year)
            ->whereMonth('tanggal_surat', now()->month)
            ->where('status', '!=', SuratKeluar::STATUS_VOID)
            ->count();

        $jumlahVoid = SuratKeluar::query()
            ->where('tahun', $tahun)
            ->where('status', SuratKeluar::STATUS_VOID)
            ->count();

        return [
            Stat::make('Nomor Terakhir Terbit', '#' . str_pad((string) $urut, 3, '0', STR_PAD_LEFT))
                ->description(new HtmlString(
                    '<span class="font-mono-nomor sipada-nomor-stat">' .
                    e($suratTerakhir?->nomor_lengkap ?? "Urutan tahun {$tahun}") .
                    '</span>'
                ))
                ->extraAttributes(['class' => 'cursor-pointer'])
                ->url($suratTerakhir
                    ? SuratKeluarResource::getUrl('view', ['record' => $suratTerakhir->id])
                    : SuratKeluarResource::getUrl('index'))
                ->color('primary'),

            Stat::make('Surat Masuk Bulan Ini', (string) $masukBulanIni)
                ->description('Bulan ' . now()->translatedFormat('F Y'))
                ->descriptionIcon(Heroicon::OutlinedInboxArrowDown)
                ->url(SuratMasukResource::getUrl('index', [
                    'bulan' => now()->month,
                    'tahun' => now()->year,
                ]))
                ->color('info'),

            Stat::make('Surat Keluar Bulan Ini', (string) $keluarBulanIni)
                ->description('Bulan ' . now()->translatedFormat('F Y'))
                ->descriptionIcon(Heroicon::OutlinedPaperAirplane)
                ->url(SuratKeluarResource::getUrl('index', [
                    'bulan' => now()->month,
                    'tahun' => now()->year,
                ]))
                ->color('success'),

            Stat::make('Nomor VOID', (string) $jumlahVoid)
                ->description("Tahun {$tahun} (tidak dipakai ulang)")
                ->descriptionIcon(Heroicon::OutlinedNoSymbol)
                ->url(SuratKeluarResource::getUrl('index', ['status' => SuratKeluar::STATUS_VOID]))
                ->color('danger'),
        ];
    }
}
