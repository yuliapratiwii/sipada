<?php

namespace App\Filament\Resources;

use Illuminate\Support\Facades\Cache;
use App\Filament\Resources\SuratMasukResource\Pages\CreateSuratMasuk;
use App\Filament\Resources\SuratMasukResource\Pages\EditSuratMasuk;
use App\Filament\Resources\SuratMasukResource\Pages\ListSuratMasuk;
use App\Filament\Resources\SuratMasukResource\Pages\ViewSuratMasuk;
use App\Models\AuditLog;
use App\Models\Disposisi;
use App\Models\KodeArsip;
use App\Models\SuratMasuk;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SuratMasukResource extends Resource
{
    protected static ?string $model = SuratMasuk::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'Surat Masuk';

    protected static ?string $modelLabel = 'Surat Masuk';

    protected static ?string $pluralModelLabel = 'Surat Masuk';

    protected static string|\UnitEnum|null $navigationGroup = 'Persuratan';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'perihal';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pencatatan Surat Masuk')
                ->columnSpanFull()
                ->schema([
                    Placeholder::make('info_agenda')
                        ->label('Nomor Agenda')
                        ->content('Nomor agenda otomatis per tahun (1, 2, 3, ...) akan dikunci saat disimpan.')
                        ->visibleOn('create'),

                    Grid::make(2)->schema([
                        TextInput::make('nomor_surat_pengirim')
                            ->label('Nomor Surat dari Pengirim')
                            ->placeholder('Ketik apa adanya sesuai surat fisik')
                            ->maxLength(150),

                        Select::make('kategori')
                            ->label('Kategori Surat Masuk')
                            ->options(SuratMasuk::KATEGORI_LIST)
                            ->required()
                            ->default('Lainnya'),

                        DatePicker::make('tanggal_surat')
                            ->label('Tanggal Surat')
                            ->default(now()),

                        DatePicker::make('tanggal_diterima')
                            ->label('Tanggal Diterima')
                            ->required()
                            ->default(now()),

                        TextInput::make('pengirim')
                            ->label('Pengirim / Instansi')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('nama_penerima')
                            ->label('Nama Penerima di Kantor')
                            ->maxLength(120),
                    ]),

                    Textarea::make('perihal')
                        ->label('Perihal / Isi Surat')
                        ->required()
                        ->rows(3),

                    Grid::make(2)->schema([
                        Select::make('kode_arsip')
                            ->label('Kode Arsip (Opsional)')
                            ->searchable()
                            ->placeholder('Pilih atau ketik kode/uraian arsip...')
                            ->options(fn () => Cache::remember('kode_arsip_initial_40', 3600, fn () => KodeArsip::query()
                                ->where('aktif', true)
                                ->orderBy('kode')
                                ->limit(40)
                                ->get()
                                ->mapWithKeys(fn ($k) => [$k->kode => "{$k->kode} — {$k->uraian}"])
                                ->all()))
                            ->getSearchResultsUsing(fn (string $search) => KodeArsip::query()
                                ->where('aktif', true)
                                ->where(fn ($q) => $q->where('kode', 'like', "%{$search}%")->orWhere('uraian', 'like', "%{$search}%"))
                                ->limit(30)
                                ->get()
                                ->mapWithKeys(fn ($k) => [$k->kode => "{$k->kode} — {$k->uraian}"])
                                ->all())
                            ->getOptionLabelUsing(fn (?string $value) => $value
                                ? (($k = KodeArsip::query()->where('kode', $value)->first()) ? "{$k->kode} — {$k->uraian}" : $value)
                                : null)
                            ->createOptionForm([
                                TextInput::make('kode')->label('Kode Arsip')->placeholder('mis. VS.600')->required()->unique(KodeArsip::class, 'kode'),
                                TextInput::make('uraian')->label('Uraian')->required(),
                            ])
                            ->createOptionUsing(function (array $data): string {
                                $kode = strtoupper(trim($data['kode']));
                                KodeArsip::query()->create([
                                    'kode' => $kode,
                                    'uraian' => trim($data['uraian']),
                                    'kategori' => substr($kode, 0, 2),
                                    'aktif' => true,
                                ]);
                                Cache::forget('kode_arsip_initial_40');

                                return $kode;
                            }),

                        FileUpload::make('file_scan')
                            ->label('Unggah Scan PDF')
                            ->disk('uploads')
                            ->directory('surat-masuk')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->persistFiltersInSession()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('no_agenda')
                    ->label('No. Agenda')
                    ->sortable()
                    ->formatStateUsing(fn ($state, SuratMasuk $record) => "#{$state}/{$record->tahun}")
                    ->extraAttributes(['class' => 'font-mono-nomor font-medium']),

                TextColumn::make('tanggal_diterima')
                    ->label('Tgl Diterima')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('nomor_surat_pengirim')
                    ->label('Nomor Pengirim')
                    ->searchable()
                    ->limit(28)
                    ->extraAttributes(['class' => 'font-mono-nomor text-xs']),

                TextColumn::make('pengirim')
                    ->label('Pengirim')
                    ->searchable()
                    ->limit(30),

                TextColumn::make('perihal')
                    ->label('Perihal')
                    ->searchable()
                    ->limit(45)
                    ->wrap(),

                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        SuratMasuk::STATUS_SELESAI => 'success',
                        SuratMasuk::STATUS_DIDISPOSISI, SuratMasuk::STATUS_DITINDAKLANJUTI => 'warning',
                        SuratMasuk::STATUS_BARU => 'info',
                        default => 'gray',
                    }),
            ])
            ->filtersLayout(FiltersLayout::Modal)
            ->filtersFormColumns(2)
            ->filters([
                SelectFilter::make('tahun')
                    ->label('Tahun')
                    ->options([
                        2025 => '2025',
                        2026 => '2026',
                        2027 => '2027',
                    ]),
                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options([
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                    ])
                    ->query(fn ($query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn ($q, $bulan) => $q->whereMonth('tanggal_diterima', (int) $bulan)
                    )),
                SelectFilter::make('kategori')
                    ->label('Kategori')
                    ->options(SuratMasuk::KATEGORI_LIST),
                SelectFilter::make('kode_arsip')
                    ->label('Kode Arsip')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => KodeArsip::query()
                        ->where('kode', 'like', "%{$search}%")
                        ->orWhere('uraian', 'like', "%{$search}%")
                        ->limit(30)
                        ->pluck('kode', 'kode')
                        ->all()),
                SelectFilter::make('status')->options([
                    SuratMasuk::STATUS_BARU => 'Baru',
                    SuratMasuk::STATUS_DIDISPOSISI => 'Didisposisi',
                    SuratMasuk::STATUS_DITINDAKLANJUTI => 'Ditindaklanjuti',
                    SuratMasuk::STATUS_SELESAI => 'Selesai',
                ]),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                EditAction::make()->label('Ubah'),

                Action::make('disposisi')
                    ->label('Kirim Disposisi')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->color('warning')
                    ->visible(fn (SuratMasuk $record) => auth()->user()?->can('disposisi', $record) ?? false)
                    ->form([
                        Select::make('kepada_id')
                            ->label('Disposisi Kepada')
                            ->options(fn () => User::query()->where('aktif', true)->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Textarea::make('instruksi')
                            ->label('Instruksi Disposisi')
                            ->required()
                            ->rows(3),
                        DatePicker::make('batas_waktu')
                            ->label('Batas Waktu (Opsional)'),
                    ])
                    ->action(function (SuratMasuk $record, array $data) {
                        Disposisi::query()->create([
                            'surat_masuk_id' => $record->id,
                            'dari_id' => auth()->id(),
                            'kepada_id' => $data['kepada_id'],
                            'instruksi' => $data['instruksi'],
                            'batas_waktu' => $data['batas_waktu'] ?? null,
                            'status' => 'BARU',
                        ]);
                        $record->update(['status' => SuratMasuk::STATUS_DIDISPOSISI]);
                        AuditLog::record('DISPOSISI_SURAT_MASUK', 'surat_masuk', $record->id, [
                            'kepada_id' => $data['kepada_id'],
                            'instruksi' => $data['instruksi'],
                        ]);
                        Notification::make()->title('Disposisi berhasil dikirim')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuratMasuk::route('/'),
            'create' => CreateSuratMasuk::route('/catat'),
            'view' => ViewSuratMasuk::route('/{record}'),
            'edit' => EditSuratMasuk::route('/{record}/edit'),
        ];
    }
}
