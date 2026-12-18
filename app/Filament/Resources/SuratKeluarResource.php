<?php

namespace App\Filament\Resources;

use Illuminate\Support\Facades\Cache;
use App\Filament\Resources\SuratKeluarResource\Pages\CreateSuratKeluar;
use App\Filament\Resources\SuratKeluarResource\Pages\ListSuratKeluar;
use App\Filament\Resources\SuratKeluarResource\Pages\ViewSuratKeluar;
use App\Models\AuditLog;
use App\Models\KodeArsip;
use App\Models\SuratKeluar;
use App\Models\User;
use App\Services\PenomoranService;
use App\Services\SuratKeluarDocxService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class SuratKeluarResource extends Resource
{
    protected static ?string $model = SuratKeluar::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?string $navigationLabel = 'Surat Keluar';

    protected static ?string $modelLabel = 'Surat Keluar';

    protected static ?string $pluralModelLabel = 'Surat Keluar';

    protected static string|\UnitEnum|null $navigationGroup = 'Persuratan';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'nomor_lengkap';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->columnSpanFull()
                ->schema([
                Section::make('Detail Surat Keluar')
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('jenis')
                                ->label('Jenis Surat')
                                ->searchable()
                                ->options(function () {
                                    $base = collect(SuratKeluar::JENIS_LIST)->except('Surat Tugas')->all();
                                    $existing = SuratKeluar::query()
                                        ->select('jenis')
                                        ->distinct()
                                        ->whereNotNull('jenis')
                                        ->where('jenis', '!=', 'Surat Tugas')
                                        ->pluck('jenis', 'jenis')
                                        ->all();

                                    return array_merge($base, $existing);
                                })
                                ->getOptionLabelUsing(fn (?string $value) => $value)
                                ->createOptionForm([
                                    TextInput::make('jenis_baru')
                                        ->label('Nama Jenis / Kategori Surat Baru')
                                        ->placeholder('mis. Surat Edaran')
                                        ->required()
                                        ->maxLength(60),
                                ])
                                ->createOptionUsing(fn (array $data): string => trim((string) $data['jenis_baru']))
                                ->required()
                                ->live()
                                ->afterStateUpdated(function (?string $state, $set, $get) {
                                    if (blank($get('isi_surat'))) {
                                        $set('isi_surat', SuratKeluar::defaultIsiUntukJenis($state));
                                    }
                                })
                                ->default('Surat Undangan'),

                            DatePicker::make('tanggal_surat')
                                ->label('Tanggal Surat')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->closeOnDateSelection()
                                ->required()
                                ->default(now())
                                ->live(),
                        ]),

                        Select::make('kode_arsip')
                                ->label('Kode Arsip')
                                ->searchable()
                                ->required()
                                ->live()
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

                        TextInput::make('alamat_tujuan')
                            ->label('Alamat / Tujuan Surat')
                            ->live(onBlur: true)
                            ->required()
                            ->maxLength(500),

                        TextInput::make('penyusun_nama')
                            ->label('Nama Penyusun / Pemohon Nomor')
                            ->live(onBlur: true)
                            ->default(fn () => auth()->user()?->name)
                            ->datalist(fn () => User::query()->where('aktif', true)->orderBy('name')->pluck('name')->all())
                            ->helperText('Ketik beberapa huruf untuk saran nama pegawai, atau ketik manual nama lain.')
                            ->required()
                            ->maxLength(120),

                        Textarea::make('perihal')
                            ->label('Perihal / Isi Surat')
                            ->live(onBlur: true)
                            ->required()
                            ->rows(3),

                        Toggle::make('buat_dokumen')
                            ->label('Sekalian Generate Dokumen Surat (Cetak PDF / Unduh Word)')
                            ->helperText('Matikan jika hanya ingin mengambil nomor surat saja (buat surat manual).')
                            ->default(false)
                            ->live()
                            ->dehydrated(false),

                        Section::make('Konten Dokumen Surat (Untuk Cetak PDF / Unduh Word)')
                            ->visible(fn ($get) => (bool) $get('buat_dokumen'))
                            ->columns(2)
                            ->schema([
                                Select::make('sifat')
                                    ->label('Sifat')
                                    ->options([
                                        'Biasa' => 'Biasa',
                                        'Penting' => 'Penting',
                                        'Segera' => 'Segera',
                                        'Rahasia' => 'Rahasia',
                                    ])
                                    ->live()
                                    ->default('Biasa'),

                                TextInput::make('lampiran')
                                    ->label('Lampiran')
                                    ->live(onBlur: true)
                                    ->default('-')
                                    ->maxLength(100),

                                TextInput::make('tempat_tujuan')
                                    ->label('Tempat Tujuan (di bawah Yth.)')
                                    ->live(onBlur: true)
                                    ->default('di tempat')
                                    ->maxLength(120)
                                    ->columnSpan(2),

                                Textarea::make('isi_surat')
                                    ->label('Isi Surat')
                                    ->live(onBlur: true)
                                    ->default(fn () => SuratKeluar::defaultIsiUntukJenis('Surat Undangan'))
                                    ->rows(6)
                                    ->helperText('Paragraf Kop BPS, komitmen WBK/WBBM BerAKHLAK, dan penutup otomatis ditambahkan.')
                                    ->columnSpan(2),

                                TextInput::make('penandatangan_jabatan')
                                    ->label('Jabatan Penandatangan')
                                    ->live(onBlur: true)
                                    ->default('Kepala BPS Kota Lubuk Linggau')
                                    ->maxLength(120),

                                TextInput::make('penandatangan_nama')
                                    ->label('Nama Penandatangan')
                                    ->live(onBlur: true)
                                    ->default('Uray Naviandi')
                                    ->maxLength(150),

                                Textarea::make('tembusan')
                                    ->label('Tembusan Yth. (1 baris per tujuan, opsional)')
                                    ->default("Walikota Lubuk Linggau\nKepala BPS Provinsi Sumatera Selatan (sebagai laporan)")
                                    ->rows(2)
                                    ->columnSpan(2),

                                Actions::make([
                                    Action::make('preview_surat_modal')
                                        ->label('Pratinjau (A4)')
                                        ->icon(Heroicon::OutlinedEye)
                                        ->color('primary')
                                        ->modalHeading('Pratinjau Dokumen Surat (A4)')
                                        ->closeButton(true)
                                        ->modalWidth(Width::Screen)
                                        ->modalSubmitAction(false)
                                        ->modalCancelActionLabel('Tutup')
                                        ->extraModalFooterActions([
                                            Action::make('download_pdf_from_modal')
                                                ->label('Download PDF')
                                                ->icon(Heroicon::OutlinedDocumentText)
                                                ->color('gray')
                                                ->disabled(fn ($get) => ! static::isRequiredFieldsFilled($get))
                                                ->tooltip(fn ($get) => static::isRequiredFieldsFilled($get) ? null : 'Lengkapi semua kolom wajib (*) terlebih dahulu')
                                                ->action(function ($get) {
                                                    if (! static::isRequiredFieldsFilled($get)) {
                                                        Notification::make()->title('Lengkapi semua kolom wajib (*) terlebih dahulu')->danger()->send();

                                                        return null;
                                                    }
                                                    $surat = static::buildPreviewSurat($get);
                                                    $pdfBytes = Pdf::loadView('surat-keluar.pdf', ['surat' => $surat])->setPaper('a4')->output();

                                                    return response()->streamDownload(fn () => print($pdfBytes), static::downloadFilename($surat, 'pdf'), [
                                                        'Content-Type' => 'application/pdf',
                                                    ]);
                                                }),
                                            Action::make('download_word_from_modal')
                                                ->label('Download Word')
                                                ->icon(Heroicon::OutlinedDocumentArrowDown)
                                                ->color('info')
                                                ->disabled(fn ($get) => ! static::isRequiredFieldsFilled($get))
                                                ->tooltip(fn ($get) => static::isRequiredFieldsFilled($get) ? null : 'Lengkapi semua kolom wajib (*) terlebih dahulu')
                                                ->action(function ($get) {
                                                    if (! static::isRequiredFieldsFilled($get)) {
                                                        Notification::make()->title('Lengkapi semua kolom wajib (*) terlebih dahulu')->danger()->send();

                                                        return null;
                                                    }
                                                    $surat = static::buildPreviewSurat($get);
                                                    $path = app(SuratKeluarDocxService::class)->generate($surat);

                                                    return response()->download($path, static::downloadFilename($surat, 'docx'))->deleteFileAfterSend(true);
                                                }),
                                            Action::make('print_modal_preview')
                                                ->label('Print')
                                                ->icon(Heroicon::OutlinedPrinter)
                                                ->color('primary')
                                                ->extraAttributes([
                                                    'type' => 'button',
                                                    'x-on:click.prevent' => "const f = document.getElementById('sipada-live-preview-frame'); if (f) { const w = window.open('', '_blank'); if (w) { const raw = f.getAttribute('srcdoc') || ''; w.document.open(); w.document.write(raw.replace(/<script[\\s\\S]*?<\\/script>/gi, '')); w.document.close(); w.focus(); setTimeout(() => w.print(), 350); } }",
                                                ]),
                                        ])
                                        ->modalContent(function ($get) {
                                            $surat = static::buildPreviewSurat($get);
                                            $html = view('surat-keluar.cetak', ['surat' => $surat, 'isPreview' => true])->render();

                                            return new HtmlString(
                                                '<iframe id="sipada-live-preview-frame" srcdoc="' . e($html) . '" ' .
                                                'style="width:100%; height:calc(100vh - 200px); min-height:280px; border:1px solid #323639; border-radius:8px; background:#525659;"></iframe>'
                                            );
                                        }),

                                    Action::make('download_pdf_draft')
                                        ->label('Download PDF')
                                        ->icon(Heroicon::OutlinedDocumentText)
                                        ->color('gray')
                                        ->disabled(fn ($get) => ! static::isRequiredFieldsFilled($get))
                                        ->tooltip(fn ($get) => static::isRequiredFieldsFilled($get) ? null : 'Lengkapi semua kolom wajib (*) terlebih dahulu')
                                        ->action(function ($get) {
                                            if (! static::isRequiredFieldsFilled($get)) {
                                                Notification::make()->title('Lengkapi semua kolom wajib (*) terlebih dahulu')->danger()->send();

                                                return null;
                                            }
                                            $surat = static::buildPreviewSurat($get);
                                            $pdfBytes = Pdf::loadView('surat-keluar.pdf', ['surat' => $surat])->setPaper('a4')->output();

                                            return response()->streamDownload(fn () => print($pdfBytes), static::downloadFilename($surat, 'pdf'), [
                                                'Content-Type' => 'application/pdf',
                                            ]);
                                        }),

                                    Action::make('download_word_draft')
                                        ->label('Download Word')
                                        ->icon(Heroicon::OutlinedDocumentArrowDown)
                                        ->color('info')
                                        ->disabled(fn ($get) => ! static::isRequiredFieldsFilled($get))
                                        ->tooltip(fn ($get) => static::isRequiredFieldsFilled($get) ? null : 'Lengkapi semua kolom wajib (*) terlebih dahulu')
                                        ->action(function ($get) {
                                            if (! static::isRequiredFieldsFilled($get)) {
                                                Notification::make()->title('Lengkapi semua kolom wajib (*) terlebih dahulu')->danger()->send();

                                                return null;
                                            }
                                            $surat = static::buildPreviewSurat($get);
                                            $path = app(SuratKeluarDocxService::class)->generate($surat);

                                            return response()->download($path, static::downloadFilename($surat, 'docx'))->deleteFileAfterSend(true);
                                        }),
                                ])->columnSpan(2),
                            ]),
                    ]),

                Section::make('Pratinjau Nomor Surat')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Placeholder::make('pratinjau_nomor')
                            ->label('Format Nomor yang Akan Diterbitkan')
                            ->content(function ($get) {
                                $jenis = $get('jenis') ?? 'Surat Undangan';
                                $kode = $get('kode_arsip') ?? 'KODE';
                                $tgl = $get('tanggal_surat');
                                $tahun = $tgl ? \Carbon\Carbon::parse($tgl)->year : (int) now()->year;
                                $preview = app(PenomoranService::class)->pratinjauFormat($jenis, $kode, $tahun);

                                return new HtmlString(
                                    '<div class="p-4 rounded-lg border border-blue-200 bg-blue-50 dark:bg-slate-800 dark:border-slate-700">' .
                                    '<div class="font-mono-nomor text-lg font-semibold text-blue-900 dark:text-blue-200 break-all">' . e($preview) . '</div>' .
                                    '<div class="mt-2 text-xs text-slate-600 dark:text-slate-400">Estimasi nomor urut berikutnya berdasarkan nomor terakhir. Nomor resmi <strong>akan dikunci saat diterbitkan</strong> oleh server.</div>' .
                                    '</div>'
                                );
                            }),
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
                TextColumn::make('nomor_lengkap')
                    ->label('Nomor Surat')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->extraAttributes(['class' => 'font-mono-nomor font-medium']),

                TextColumn::make('tanggal_surat')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('jenis')
                    ->label('Jenis')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('alamat_tujuan')
                    ->label('Tujuan')
                    ->searchable()
                    ->limit(30),

                TextColumn::make('perihal')
                    ->label('Perihal')
                    ->searchable()
                    ->limit(45)
                    ->wrap(),

                TextColumn::make('kode_arsip')
                    ->label('Kode Arsip')
                    ->extraAttributes(['class' => 'font-mono-nomor']),

                TextColumn::make('penyusun_nama')
                    ->label('Penyusun')
                    ->searchable()
                    ->default(fn (SuratKeluar $record) => $record->penyusun?->name ?? '-'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        SuratKeluar::STATUS_TERKIRIM, SuratKeluar::STATUS_DITANDATANGANI => 'success',
                        SuratKeluar::STATUS_DRAF_NOMOR, SuratKeluar::STATUS_MENUNGGU_TTD => 'warning',
                        SuratKeluar::STATUS_VOID => 'danger',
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
                        fn ($q, $bulan) => $q->whereMonth('tanggal_surat', (int) $bulan)
                    )),
                SelectFilter::make('jenis')
                    ->label('Jenis Surat')
                    ->options(SuratKeluar::JENIS_LIST),
                SelectFilter::make('kode_arsip')
                    ->label('Kode Arsip')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => KodeArsip::query()
                        ->where('kode', 'like', "%{$search}%")
                        ->orWhere('uraian', 'like', "%{$search}%")
                        ->limit(30)
                        ->pluck('kode', 'kode')
                        ->all()),
                SelectFilter::make('status')
                    ->options([
                        SuratKeluar::STATUS_DRAF_NOMOR => 'Draf Nomor',
                        SuratKeluar::STATUS_TERKIRIM => 'Terkirim',
                        SuratKeluar::STATUS_VOID => 'VOID',
                    ]),
            ])
            ->recordActions([
                Action::make('salin')
                    ->label('Salin Nomor')
                    ->icon(Heroicon::OutlinedClipboardDocument)
                    ->color('primary')
                    ->extraAttributes(fn (SuratKeluar $record) => [
                        'x-on:click.stop.prevent' => "navigator.clipboard.writeText('" . addslashes($record->nomor_lengkap) . "'); new FilamentNotification().title('Nomor disalin: " . addslashes($record->nomor_lengkap) . "').success().send()",
                    ]),

                Action::make('cetak_pdf')
                    ->label('Cetak / PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->visible(fn (SuratKeluar $record) => filled($record->isi_surat))
                    ->url(fn (SuratKeluar $record) => route('surat-keluar.cetak', $record), true),

                Action::make('unduh_docx')
                    ->label('Unduh Word')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('info')
                    ->visible(fn (SuratKeluar $record) => filled($record->isi_surat))
                    ->url(fn (SuratKeluar $record) => route('surat-keluar.docx', $record), true),

                ViewAction::make()->label('Detail'),

                Action::make('void')
                    ->label('VOID Nomor')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->visible(fn (SuratKeluar $record) => auth()->user()?->can('void', $record) ?? false)
                    ->form([
                        Textarea::make('alasan_void')
                            ->label('Alasan VOID')
                            ->required()
                            ->minLength(5),
                    ])
                    ->action(function (SuratKeluar $record, array $data) {
                        app(PenomoranService::class)->voidSuratKeluar(
                            $record,
                            $data['alasan_void'],
                            auth()->id(),
                            request()->ip()
                        );
                        Notification::make()->title('Nomor surat telah di-VOID')->warning()->send();
                    }),
            ]);
    }

    public static function isRequiredFieldsFilled(callable $get): bool
    {
        return filled($get('jenis'))
            && filled($get('tanggal_surat'))
            && filled($get('kode_arsip'))
            && filled($get('alamat_tujuan'))
            && filled($get('penyusun_nama'))
            && filled($get('perihal'));
    }

    public static function downloadFilename(SuratKeluar $surat, string $extension): string
    {
        $safeNomor = str_replace(['/', '\\'], '-', (string) $surat->nomor_lengkap);

        return "Surat {$safeNomor}.{$extension}";
    }

    public static function buildPreviewSurat(callable $get): SuratKeluar
    {
        $jenis = $get('jenis') ?? 'Surat Undangan';
        $kode = $get('kode_arsip') ?? 'KODE';
        $tgl = $get('tanggal_surat') ? \Carbon\Carbon::parse($get('tanggal_surat')) : now();
        $nomor = app(PenomoranService::class)->pratinjauFormat($jenis, $kode, $tgl->year);

        return new SuratKeluar([
            'jenis' => $jenis,
            'nomor_lengkap' => $nomor,
            'tanggal_surat' => $tgl,
            'sifat' => $get('sifat') ?: 'Biasa',
            'lampiran' => $get('lampiran') ?: '-',
            'perihal' => $get('perihal') ?: '-',
            'alamat_tujuan' => $get('alamat_tujuan') ?: '-',
            'tempat_tujuan' => $get('tempat_tujuan') ?: 'di tempat',
            'isi_surat' => $get('isi_surat') ?: SuratKeluar::defaultIsiUntukJenis($jenis),
            'penandatangan_jabatan' => $get('penandatangan_jabatan') ?: 'Kepala BPS Kota Lubuk Linggau',
            'penandatangan_nama' => $get('penandatangan_nama') ?: 'Uray Naviandi',
            'tembusan' => $get('tembusan'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuratKeluar::route('/'),
            'create' => CreateSuratKeluar::route('/ambil-nomor'),
            'view' => ViewSuratKeluar::route('/{record}'),
        ];
    }
}
