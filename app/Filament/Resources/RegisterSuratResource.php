<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RegisterSuratResource\Pages\ListRegisterSurat;
use App\Models\KodeArsip;
use App\Models\RegisterSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RegisterSuratResource extends Resource
{
    protected static ?string $model = RegisterSurat::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $navigationLabel = 'Register Surat';

    protected static ?string $modelLabel = 'Register Surat';

    protected static ?string $pluralModelLabel = 'Register Surat';

    protected static string|\UnitEnum|null $navigationGroup = 'Persuratan';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('nomor_urut', 'desc')
            ->persistFiltersInSession()
            ->recordUrl(fn (RegisterSurat $record) => $record->arah === 'MASUK'
                ? SuratMasukResource::getUrl('view', ['record' => $record->sumber_id])
                : SuratKeluarResource::getUrl('view', ['record' => $record->sumber_id]))
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('arah')
                    ->label('Arah')
                    ->badge()
                    ->color(fn (string $state) => $state === 'MASUK' ? 'info' : 'primary')
                    ->formatStateUsing(fn (string $state) => $state === 'MASUK' ? 'Masuk' : 'Keluar'),

                TextColumn::make('nomor_utama')
                    ->label('Nomor / Agenda')
                    ->searchable(['nomor_utama', 'nomor_pengirim'])
                    ->sortable(['nomor_urut', 'nomor_utama'])
                    ->copyable()
                    ->extraAttributes(['class' => 'font-mono-nomor font-medium']),

                TextColumn::make('tanggal_surat')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('jenis')
                    ->label('Jenis / Kategori')
                    ->wrap(),

                TextColumn::make('pihak_terkait')
                    ->label('Pengirim / Tujuan')
                    ->searchable()
                    ->limit(35)
                    ->wrap(),

                TextColumn::make('perihal')
                    ->label('Perihal / Isi Surat')
                    ->searchable()
                    ->limit(50)
                    ->wrap(),

                TextColumn::make('kode_arsip')
                    ->label('Kode Arsip')
                    ->extraAttributes(['class' => 'font-mono-nomor'])
                    ->placeholder('-'),

                TextColumn::make('penyusun_nama')
                    ->label('Penyusun / Penerima')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'TERKIRIM', 'DITANDATANGANI', 'SELESAI' => 'success',
                        'DRAF_NOMOR', 'MENUNGGU_TTD', 'DIDISPOSISI', 'DITINDAKLANJUTI' => 'warning',
                        'VOID' => 'danger',
                        'BARU' => 'info',
                        default => 'gray',
                    }),
            ])
            ->filtersLayout(FiltersLayout::Modal)
            ->filtersFormColumns(2)
            ->filters([
                SelectFilter::make('arah')
                    ->label('Arah Surat')
                    ->options([
                        'MASUK' => 'Surat Masuk',
                        'KELUAR' => 'Surat Keluar',
                    ]),

                SelectFilter::make('jenis')
                    ->label('Jenis / Kategori')
                    ->options(array_merge(SuratKeluar::JENIS_LIST, SuratMasuk::KATEGORI_LIST)),

                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options([
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                    ])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $bulan) => $q->whereMonth('tanggal_surat', (int) $bulan)
                    )),

                SelectFilter::make('tahun')
                    ->label('Tahun')
                    ->options([
                        2025 => '2025',
                        2026 => '2026',
                        2027 => '2027',
                    ]),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'BARU' => 'Baru (Masuk)',
                        'DIDISPOSISI' => 'Didisposisi (Masuk)',
                        'SELESAI' => 'Selesai (Masuk)',
                        'DRAF_NOMOR' => 'Draf Nomor (Keluar)',
                        'TERKIRIM' => 'Terkirim (Keluar)',
                        'VOID' => 'VOID (Keluar)',
                    ]),

                SelectFilter::make('kode_arsip')
                    ->label('Kode Arsip')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => KodeArsip::query()
                        ->where('kode', 'like', "%{$search}%")
                        ->orWhere('uraian', 'like', "%{$search}%")
                        ->limit(30)
                        ->pluck('kode', 'kode')
                        ->all()),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (RegisterSurat $record) => $record->arah === 'MASUK'
                        ? SuratMasukResource::getUrl('view', ['record' => $record->sumber_id])
                        : SuratKeluarResource::getUrl('view', ['record' => $record->sumber_id])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegisterSurat::route('/'),
        ];
    }
}
