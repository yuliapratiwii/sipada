<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SuratTugasResource\Pages\CreateSuratTugas;
use App\Filament\Resources\SuratTugasResource\Pages\EditSuratTugas;
use App\Filament\Resources\SuratTugasResource\Pages\ListSuratTugas;
use App\Filament\Resources\SuratTugasResource\Pages\ViewSuratTugas;
use App\Http\Controllers\SuratTugasDokumenController;
use App\Models\KodeArsip;
use App\Models\SuratKeluar;
use App\Models\SuratTugas;
use App\Models\SuratTugasPeserta;
use App\Models\UrutanNomor;
use App\Models\User;
use App\Services\PenomoranService;
use App\Services\SpdDocxService;
use App\Services\SuratTugasDocxService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SuratTugasResource extends Resource
{
    protected static ?string $model = SuratTugasPeserta::class;

    protected static ?string $slug = 'surat-tugas';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $navigationLabel = 'Surat Tugas & SPD';

    protected static ?string $modelLabel = 'Surat Tugas & SPD';

    protected static ?string $pluralModelLabel = 'Surat Tugas & SPD';

    protected static string|\UnitEnum|null $navigationGroup = 'Persuratan';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            // 1. Informasi Peserta (Pegawai / Mitra) di paling atas
            Section::make('Daftar Pegawai / Mitra Statistik (Bagian Kepada)')
                ->columnSpanFull()
                ->visibleOn('create')
                ->description(fn ($get) => count($get('peserta_list') ?? []) > 1
                    ? '🔵 ' . count($get('peserta_list') ?? []) . ' peserta dipilih'
                    : 'Pilih Pegawai (terbit SPD) atau Mitra (tanpa SPD, form ringkas).')
                ->extraAttributes(fn ($get) => count($get('peserta_list') ?? []) > 1
                    ? ['class' => 'ring-2 ring-blue-500/70 bg-blue-50/40 dark:bg-blue-950/20 rounded-xl']
                    : [])
                ->headerActions([
                    Action::make('download_template_mitra')
                        ->label('Template Excel Mitra')
                        ->icon(Heroicon::OutlinedDocumentArrowDown)
                        ->color('gray')
                        ->action(function () {
                            $spreadsheet = new Spreadsheet();
                            $sheet = $spreadsheet->getActiveSheet();
                            $sheet->setTitle('Daftar Mitra');
                            $headers = ['nama_lengkap', 'jabatan', 'uraian_tugas', 'tujuan', 'menimbang', 'tanggal_surat'];
                            foreach ($headers as $colIdx => $h) {
                                $cell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1) . '1';
                                $sheet->setCellValue($cell, $h);
                            }
                            $sheet->fromArray([
                                ['Budi Santoso', 'Mitra Statistik', 'Melakukan Pencacahan Lapangan Susenas Wilayah A', 'Kecamatan Lubuklinggau Timur I', '', '2026-12-22'],
                                ['Siti Aminah', 'Petugas Pendataan Lapangan', '', '', '', ''],
                            ], null, 'A2');
                            $sheet->getStyle('A1:F1')->getFont()->setBold(true);
                            $sheet->getColumnDimension('A')->setWidth(28);
                            $sheet->getColumnDimension('B')->setWidth(26);
                            $sheet->getColumnDimension('C')->setWidth(42);
                            $sheet->getColumnDimension('D')->setWidth(28);
                            $sheet->getColumnDimension('E')->setWidth(28);
                            $sheet->getColumnDimension('F')->setWidth(16);

                            $tmp = tempnam(sys_get_temp_dir(), 'mitra_tpl_') . '.xlsx';
                            (new Xlsx($spreadsheet))->save($tmp);

                            return response()->download($tmp, 'Template_Import_Mitra_SIPADA.xlsx')->deleteFileAfterSend(true);
                        }),

                    Action::make('import_mitra_excel')
                        ->label('Impor Excel Mitra')
                        ->icon(Heroicon::OutlinedArrowUpTray)
                        ->color('info')
                        ->modalHeading('Impor Daftar Mitra Statistik dari Excel')
                        ->modalDescription('Kolom wajib: nama_lengkap. Kolom opsional: jabatan, uraian_tugas, tujuan, menimbang, tanggal_surat (kosongkan jika sama dengan form di bawah).')
                        ->form([
                            FileUpload::make('file_excel')
                                ->label('File Excel / CSV Daftar Mitra')
                                ->acceptedFileTypes([
                                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                    'application/vnd.ms-excel',
                                    'text/csv',
                                ])
                                ->storeFiles(false)
                                ->required(),
                        ])
                        ->action(function (array $data, $get, $set) {
                            $file = $data['file_excel'] ?? null;
                            if (! $file instanceof TemporaryUploadedFile) {
                                Notification::make()->title('File tidak valid')->danger()->send();

                                return;
                            }

                            $spreadsheet = IOFactory::load($file->getRealPath());
                            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
                            $imported = [];
                            foreach ($rows as $i => $row) {
                                $nama = trim((string) ($row[0] ?? ''));
                                $jabatan = trim((string) ($row[1] ?? ''));
                                $tugasKhusus = trim((string) ($row[2] ?? ''));
                                $tujuanKhusus = trim((string) ($row[3] ?? ''));
                                $menimbangKhusus = trim((string) ($row[4] ?? ''));
                                $tglRaw = $row[5] ?? null;

                                if ($nama === '' || ($i === 0 && in_array(strtolower($nama), ['nama', 'nama_lengkap', 'nama lengkap', 'nama mitra'], true))) {
                                    continue;
                                }

                                $tglKhusus = null;
                                if (is_numeric($tglRaw) && (float) $tglRaw > 25000) {
                                    $tglKhusus = ExcelDate::excelToDateTimeObject((float) $tglRaw)->format('Y-m-d');
                                } elseif (filled($tglRaw)) {
                                    try {
                                        $tglKhusus = \Carbon\Carbon::parse((string) $tglRaw)->format('Y-m-d');
                                    } catch (\Throwable) {
                                        $tglKhusus = null;
                                    }
                                }

                                $imported[(string) Str::uuid()] = [
                                    'tipe_peserta' => 'MITRA',
                                    'user_id' => null,
                                    'nama_mitra' => $nama,
                                    'nip' => null,
                                    'jabatan' => $jabatan !== '' ? $jabatan : 'Mitra Statistik',
                                    'tugas' => $tugasKhusus !== '' ? $tugasKhusus : null,
                                    'tujuan' => $tujuanKhusus !== '' ? $tujuanKhusus : null,
                                    'menimbang' => $menimbangKhusus !== '' ? $menimbangKhusus : null,
                                    'tanggal_surat' => $tglKhusus,
                                ];
                            }

                            if (empty($imported)) {
                                Notification::make()->title('Tidak ada baris nama mitra yang terbaca')->warning()->send();

                                return;
                            }

                            $existing = collect($get('peserta_list') ?? [])
                                ->filter(fn ($r) => filled($r['user_id'] ?? null) || filled($r['nama_mitra'] ?? null))
                                ->all();

                            $set('peserta_list', array_merge($existing, $imported));
                            Notification::make()
                                ->title(count($imported) . ' Mitra berhasil dimuat ke daftar peserta')
                                ->success()
                                ->send();
                        }),

                    Action::make('tambah_peserta_header')
                        ->label('+ Tambah Peserta')
                        ->icon(Heroicon::OutlinedUserPlus)
                        ->color('primary')
                        ->extraAttributes(['class' => 'shrink-0'])
                        ->action(function ($get, $set) {
                            $list = $get('peserta_list') ?? [];
                            $list[(string) Str::uuid()] = ['tipe_peserta' => 'PEGAWAI'];
                            $set('peserta_list', $list);
                        }),
                ])
                ->schema([
                    Repeater::make('peserta_list')
                        ->label('Peserta')
                        ->minItems(1)
                        ->defaultItems(1)
                        ->addable(false)
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 2])->schema([
                                Select::make('tipe_peserta')
                                    ->label('Status Peserta')
                                    ->options([
                                        'PEGAWAI' => 'Pegawai (Terbit SPD)',
                                        'MITRA' => 'Mitra (Tanpa SPD)',
                                    ])
                                    ->default('PEGAWAI')
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function ($state, $set) {
                                        if ($state === 'MITRA') {
                                            $set('user_id', null);
                                            $set('nip', null);
                                            $set('jabatan', 'Mitra Statistik');
                                        }
                                    }),

                                Select::make('user_id')
                                    ->label('Pilih Pegawai')
                                    ->placeholder('Pilih pegawai...')
                                    ->searchable()
                                    ->live()
                                    ->distinct()
                                    ->visible(fn ($get) => ($get('tipe_peserta') ?? 'PEGAWAI') === 'PEGAWAI')
                                    ->required(fn ($get) => ($get('tipe_peserta') ?? 'PEGAWAI') === 'PEGAWAI')
                                    ->options(function ($get) {
                                        $currentId = $get('user_id');
                                        $selectedIds = collect($get('../../peserta_list') ?? [])
                                            ->pluck('user_id')
                                            ->filter(fn ($id) => filled($id) && (string) $id !== (string) $currentId)
                                            ->map(fn ($id) => (int) $id)
                                            ->all();

                                        return User::query()
                                            ->where('aktif', true)
                                            ->when(! empty($selectedIds), fn ($q) => $q->whereNotIn('id', $selectedIds))
                                            ->orderBy('name')
                                            ->pluck('name', 'id');
                                    })
                                    ->afterStateUpdated(function ($state, $set) {
                                        if ($state && ($u = User::find($state))) {
                                            $set('nama_mitra', $u->name);
                                            $set('nip', $u->nip);
                                            $set('golongan', $u->golongan);
                                            $set('jabatan', $u->jabatan);
                                        }
                                    }),

                                TextInput::make('tugas')
                                    ->label('Tugas Khusus Mitra (Opsional)')
                                    ->placeholder('Kosongkan jika sama dengan form di bawah')
                                    ->visible(fn ($get) => ($get('tipe_peserta') ?? 'PEGAWAI') === 'MITRA')
                                    ->live(onBlur: true)
                                    ->maxLength(500),
                            ]),

                            Grid::make(['default' => 1, 'md' => 3])
                                ->visible(fn ($get) => ($get('tipe_peserta') ?? 'PEGAWAI') === 'PEGAWAI')
                                ->schema([
                                    TextInput::make('nama_mitra')->label('Nama Lengkap')->live(onBlur: true)->required()->maxLength(150),
                                    TextInput::make('nip')->label('NIP')->extraAttributes(['class' => 'font-mono-nomor'])->maxLength(40),
                                    TextInput::make('jabatan')->label('Jabatan')->maxLength(120),
                                ]),

                            Grid::make(['default' => 1, 'md' => 2])
                                ->visible(fn ($get) => ($get('tipe_peserta') ?? 'PEGAWAI') === 'MITRA')
                                ->schema([
                                    TextInput::make('nama_mitra')->label('Nama Lengkap')->live(onBlur: true)->required()->maxLength(150),
                                    TextInput::make('jabatan')->label('Jabatan')->maxLength(120),
                                ]),
                        ]),
                ]),

            // 2. Form Khusus Surat Tugas
            Section::make('Informasi Surat Tugas')
                ->columnSpanFull()
                ->visibleOn('create')
                ->schema([
                    Grid::make(3)->schema([
                        Select::make('jenis')
                            ->label('Jenis Surat Tugas')
                            ->options(SuratTugas::JENIS_LIST)
                            ->required()
                            ->default('Perjadin Organik Dalam Kota'),

                        DatePicker::make('tanggal_surat')
                            ->label('Tanggal Surat Tugas')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->closeOnDateSelection()
                            ->required()
                            ->default(now())
                            ->live(),

                        Select::make('kode_arsip')
                            ->label('Kode Arsip')
                            ->searchable()
                            ->required()
                            ->live()
                            ->default('KP.650')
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
                    ]),

                    Placeholder::make('pratinjau_st_spd')
                        ->label('Pratinjau Nomor Surat Tugas & SPD Berikutnya')
                        ->content(function ($get) {
                            $kode = $get('kode_arsip') ?? 'KP.650';
                            $tgl = $get('tanggal_surat');
                            $tahun = $tgl ? \Carbon\Carbon::parse($tgl)->year : (int) now()->year;
                            $svc = app(PenomoranService::class);
                            $st = $svc->pratinjauFormat('Surat Tugas', $kode, $tahun);
                            $spd = $svc->pratinjauSpd($kode, $tahun);
                            $nextUrut = ((int) (UrutanNomor::query()
                                ->where('jenis_urutan', 'SURAT_TUGAS')
                                ->where('tahun', $tahun)
                                ->value('nomor_terakhir') ?? 0)) + 1;
                            $hasPegawai = static::hasPegawaiPeserta($get);

                            if (! $hasPegawai) {
                                return new HtmlString(
                                    '<div class="p-3 rounded-lg border border-blue-200 bg-blue-50 dark:bg-slate-800 dark:border-slate-700 text-xs space-y-1">' .
                                    '<div>No. Urut List: <span class="font-mono-nomor font-semibold text-blue-800 dark:text-blue-200">#' . e((string) $nextUrut) . '</span></div>' .
                                    '<div>No. Surat Tugas: <span class="font-mono-nomor font-semibold text-blue-800 dark:text-blue-200">' . e($st) . '</span></div>' .
                                    '<div class="text-slate-600 dark:text-slate-300">Peserta Mitra Statistik: masing-masing mendapat No. Surat Tugas tersendiri, tanpa No. SPD.</div>' .
                                    '</div>'
                                );
                            }

                            return new HtmlString(
                                '<div class="p-3 rounded-lg border border-blue-200 bg-blue-50 dark:bg-slate-800 dark:border-slate-700 text-xs space-y-1">' .
                                '<div>No. Urut List: <span class="font-mono-nomor font-semibold text-blue-800 dark:text-blue-200">#' . e((string) $nextUrut) . '</span></div>' .
                                '<div>No. Surat Tugas: <span class="font-mono-nomor font-semibold text-blue-800 dark:text-blue-200">' . e($st) . '</span></div>' .
                                '<div>No. SPD (khusus Pegawai): <span class="font-mono-nomor font-semibold text-blue-800 dark:text-blue-200">' . e($spd) . '</span></div>' .
                                '</div>'
                            );
                        }),

                    Textarea::make('menimbang')
                        ->label('Menimbang')
                        ->default("a. Bahwa dalam rangka pelaksanaan kegiatan BPS Kota Lubuk Linggau;\nb. Bahwa nama yang tersebut dalam surat ini ditugaskan untuk mengikuti kegiatan dimaksud")
                        ->helperText('Bisa diubah sesuai kegiatan. Gunakan baris baru untuk poin a, b, dst.')
                        ->rows(3),

                    Textarea::make('tugas')
                        ->label('Untuk (Uraian Tugas Default)')
                        ->helperText('Mengisi bagian "Untuk" pada Surat Tugas (dan "Maksud" di SPD). Otomatis hilang jika semua Mitra sudah punya uraian tugas sendiri.')
                        ->live(onBlur: true)
                        ->visible(fn ($get) => ! static::allParticipantsHaveField($get, 'tugas'))
                        ->required(fn ($get) => ! static::allParticipantsHaveField($get, 'tugas'))
                        ->rows(3),

                    Actions::make([
                        Action::make('preview_surat_tugas_modal')
                            ->label('Pratinjau Draf Surat Tugas (A4)')
                            ->icon(Heroicon::OutlinedEye)
                            ->color('primary')
                            ->modalHeading('Pratinjau Draf Surat Tugas (A4)')
                            ->modalDescription('Pilih peserta pada dropdown jika ada beberapa Surat Tugas terpisah. Klik "Buat" untuk mengunci nomor resmi lalu mengunduh atau mencetak.')
                            ->modalWidth(Width::Screen)
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Tutup')
                            ->modalContent(function ($get) {
                                $items = collect(static::buildPreviewSuratTugasList($get))->map(function (array $entry) {
                                    $data = SuratTugasDocxService::prepareData($entry['st']);
                                    $data['isPreview'] = true;

                                    return [
                                        'label' => $entry['label'],
                                        'html' => view('surat-tugas.cetak', $data)->render(),
                                    ];
                                })->all();

                                return static::renderPreviewSwitcher($items, 'Pilih Surat Tugas yang Ingin Dilihat');
                            }),
                    ]),
                ]),

            // 3. Form Khusus SPD (hanya tampil jika ada peserta Pegawai)
            Section::make('Informasi SPD (Surat Perjalanan Dinas)')
                ->columnSpanFull()
                ->visibleOn('create')
                ->visible(fn ($get) => static::hasPegawaiPeserta($get))
                ->description('Bagian ini khusus untuk penerbitan lembar SPD pegawai.')
                ->schema([
                    Grid::make(2)->schema([
                        Select::make('sumber_anggaran')
                            ->label('Sumber Anggaran')
                            ->options(SuratTugas::SUMBER_ANGGARAN_LIST)
                            ->required(fn ($get) => static::hasPegawaiPeserta($get))
                            ->default('DIPA'),

                        TextInput::make('mak')
                            ->label('MAK (Mata Anggaran Kegiatan)')
                            ->default('054.01.GG.2899.BMA.006.005.A.524113')
                            ->datalist([
                                '054.01.GG.2899.BMA.006.005.A.524113',
                                '054.01.GG.2899.BMA.006.005.A.521213',
                                '054.01.GG.2898.BMA.006.005.A.524113',
                                '054.01.GG.2902.FAN.ZZ1.051.A.524113',
                            ])
                            ->helperText('Contoh MAK sudah terisi, tinggal ubah angkanya atau pilih dari daftar.')
                            ->extraAttributes(['class' => 'font-mono-nomor'])
                            ->maxLength(120),
                    ]),

                    Grid::make(2)->schema([
                        DatePicker::make('tanggal_mulai')
                            ->label('Tanggal Berangkat / Mulai')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->closeOnDateSelection()
                            ->required(fn ($get) => static::hasPegawaiPeserta($get))
                            ->default(now()),

                        DatePicker::make('tanggal_selesai')
                            ->label('Tanggal Kembali / Selesai')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->closeOnDateSelection()
                            ->required(fn ($get) => static::hasPegawaiPeserta($get))
                            ->default(now()),
                    ]),

                    Grid::make(2)->schema([
                        TextInput::make('tujuan')
                            ->label('Tujuan / Lokasi Perjalanan')
                            ->live(onBlur: true)
                            ->required(fn ($get) => static::hasPegawaiPeserta($get))
                            ->maxLength(500)
                            ->columnSpan(2),

                        TextInput::make('tempat_berangkat')
                            ->label('Tempat Keberangkatan')
                            ->default('BPS Kota Lubuklinggau')
                            ->required(fn ($get) => static::hasPegawaiPeserta($get)),

                        TextInput::make('tempat_kembali')
                            ->label('Tempat Kembali')
                            ->default('BPS Kota Lubuklinggau')
                            ->required(fn ($get) => static::hasPegawaiPeserta($get)),
                    ]),

                    Grid::make(2)->schema([
                        Select::make('angkutan')
                            ->label('Alat Angkutan')
                            ->options([
                                'Kendaraan Dinas' => 'Kendaraan Dinas',
                                'Kendaraan Umum' => 'Kendaraan Umum',
                                'Pesawat Udara' => 'Pesawat Udara',
                                'Kereta Api' => 'Kereta Api',
                            ])
                            ->default('Kendaraan Umum'),

                        TextInput::make('lembar_visum')->label('Lembar Visum Dibutuhkan (Opsional)'),
                    ]),

                    Actions::make([
                        Action::make('preview_spd_modal')
                            ->label('Pratinjau Draf SPD (A4)')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->color('info')
                            ->modalHeading('Pratinjau Draf SPD (A4)')
                            ->modalDescription('Menampilkan pratinjau draf SPD untuk seluruh peserta pegawai yang dipilih. Klik "Buat" untuk menerbitkan nomor SPD resmi lalu mencetak atau mengunduh PDF / Word.')
                            ->modalWidth(Width::Screen)
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Tutup')
                            ->modalContent(function ($get) {
                                $st = static::buildPreviewSuratTugas($get);
                                $pegawaiList = $st->peserta->filter(fn ($p) => filled($p->nomor_spd))->values();
                                if ($pegawaiList->isEmpty()) {
                                    $dummy = new SuratTugasPeserta(['nama_mitra' => 'Pegawai', 'nomor_spd' => '-']);
                                    $dummy->setRelation('suratTugas', $st);
                                    $pegawaiList = collect([$dummy]);
                                }

                                $items = $pegawaiList->map(function ($peserta, $idx) {
                                    $data = SpdDocxService::prepareData($peserta);
                                    $data['isPreview'] = true;

                                    return [
                                        'label' => ($idx + 1) . '. ' . $peserta->nama_lengkap . ' (' . $peserta->nomor_spd . ')',
                                        'html' => view('spd.cetak', $data)->render(),
                                    ];
                                })->all();

                                return static::renderPreviewSwitcher($items, 'Pilih SPD Pegawai yang Ingin Dilihat');
                            }),
                    ]),
                ]),

            // Form saat EDIT (menyesuaikan: jika tidak ada SPD, hanya edit Surat Tugas & peserta)
            Section::make(fn ($record) => filled($record?->nomor_spd) ? 'Edit Data Peserta (Kepada) & Nomor SPD' : 'Edit Data Peserta (Kepada)')
                ->columnSpanFull()
                ->visibleOn('edit')
                ->columns(2)
                ->schema([
                    TextInput::make('nama_mitra')->label('Nama Lengkap (Kepada)')->required()->maxLength(150),
                    TextInput::make('jabatan')->label('Jabatan (Kepada)')->maxLength(120),
                    TextInput::make('nip')
                        ->label('NIP')
                        ->visible(fn ($record) => filled($record?->user_id))
                        ->maxLength(40),
                    TextInput::make('nomor_urut_spd')
                        ->label('No. Urut SPD')
                        ->numeric()
                        ->visible(fn ($record) => filled($record?->nomor_spd)),
                    TextInput::make('nomor_spd')
                        ->label('Nomor SPD')
                        ->visible(fn ($record) => filled($record?->nomor_spd))
                        ->extraAttributes(['class' => 'font-mono-nomor'])
                        ->maxLength(120)
                        ->columnSpan(2),
                ]),

            Section::make('Edit Surat Tugas')
                ->columnSpanFull()
                ->visibleOn('edit')
                ->columns(2)
                ->schema([
                    Placeholder::make('st_nomor_info')
                        ->label('Nomor Surat Tugas')
                        ->content(fn ($record) => $record?->suratTugas?->suratKeluar?->nomor_lengkap ?? '-'),
                    DatePicker::make('st_tanggal_surat')
                        ->label('Tanggal Surat Tugas')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->closeOnDateSelection()
                        ->required()
                        ->afterStateHydrated(fn ($set, $record) => $set('st_tanggal_surat', $record?->suratTugas?->tanggal_surat))
                        ->dehydrated(false),
                    Textarea::make('st_menimbang')
                        ->label('Menimbang')
                        ->rows(3)
                        ->columnSpan(2)
                        ->afterStateHydrated(fn ($set, $record) => $set('st_menimbang', $record?->suratTugas?->menimbang ?: "a. Bahwa dalam rangka pelaksanaan kegiatan BPS Kota Lubuk Linggau;\nb. Bahwa nama yang tersebut dalam surat ini ditugaskan untuk mengikuti kegiatan dimaksud"))
                        ->dehydrated(false),
                    Textarea::make('st_tugas')
                        ->label('Untuk (Uraian Tugas)')
                        ->rows(3)
                        ->columnSpan(2)
                        ->required()
                        ->afterStateHydrated(fn ($set, $record) => $set('st_tugas', $record?->suratTugas?->tugas))
                        ->dehydrated(false),
                    TextInput::make('st_tujuan')
                        ->label('Tujuan / Lokasi')
                        ->maxLength(500)
                        ->columnSpan(2)
                        ->afterStateHydrated(fn ($set, $record) => $set('st_tujuan', $record?->suratTugas?->tujuan))
                        ->dehydrated(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['suratTugas.suratKeluar', 'user']))
            ->defaultSort('id', 'desc')
            ->persistFiltersInSession()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('suratTugas.no_urut')
                    ->label('No. Urut')
                    ->sortable()
                    ->formatStateUsing(fn ($state, SuratTugasPeserta $record) => $state ? (string) $state : (string) $record->surat_tugas_id)
                    ->extraAttributes(['class' => 'font-mono-nomor font-semibold']),

                TextColumn::make('suratTugas.suratKeluar.nomor_lengkap')
                    ->label('No. Surat Tugas')
                    ->searchable()
                    ->copyable()
                    ->placeholder('Tanpa Nomor (Mitra)')
                    ->extraAttributes(['class' => 'font-mono-nomor font-medium']),

                TextColumn::make('nama_lengkap')
                    ->label('Nama')
                    ->searchable(['nama_mitra'])
                    ->weight('medium'),

                TextColumn::make('nomor_spd')
                    ->label('No. SPD')
                    ->searchable()
                    ->copyable()
                    ->badge()
                    ->color(fn ($state) => $state ? 'info' : 'gray')
                    ->placeholder('Tanpa SPD (Mitra)')
                    ->extraAttributes(['class' => 'font-mono-nomor']),

                TextColumn::make('suratTugas.tanggal_surat')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->getStateUsing(fn (SuratTugasPeserta $record) => $record->suratTugas?->suratKeluar?->tanggal_surat ?? $record->suratTugas?->tanggal_surat),

                TextColumn::make('suratTugas.jenis')
                    ->label('Jenis')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('suratTugas.tugas')
                    ->label('Tugas')
                    ->searchable()
                    ->limit(40)
                    ->wrap(),

                TextColumn::make('suratTugas.tujuan')
                    ->label('Tujuan')
                    ->limit(28),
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
                    ])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $tahun) => $q->whereHas('suratTugas', fn (Builder $st) => $st
                            ->whereHas('suratKeluar', fn (Builder $sk) => $sk->where('tahun', (int) $tahun))
                            ->orWhereYear('tanggal_surat', (int) $tahun))
                    )),

                SelectFilter::make('bulan')
                    ->label('Bulan')
                    ->options([
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                    ])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $bulan) => $q->whereHas('suratTugas', fn (Builder $st) => $st->whereMonth('tanggal_surat', (int) $bulan))
                    )),

                SelectFilter::make('jenis')
                    ->label('Jenis Surat Tugas')
                    ->options(SuratTugas::JENIS_LIST)
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, string $v) => $q->whereHas('suratTugas', fn (Builder $st) => $st->where('jenis', $v))
                    )),

                SelectFilter::make('sumber_anggaran')
                    ->label('Sumber Anggaran')
                    ->options(SuratTugas::SUMBER_ANGGARAN_LIST)
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, string $v) => $q->whereHas('suratTugas', fn (Builder $st) => $st->where('sumber_anggaran', $v))
                    )),

                SelectFilter::make('status_spd')
                    ->label('Status SPD')
                    ->options([
                        'ADA' => 'Ada SPD (Pegawai)',
                        'TANPA' => 'Tanpa SPD (Mitra)',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'ADA' => $query->whereNotNull('nomor_spd'),
                        'TANPA' => $query->whereNull('nomor_spd'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                EditAction::make()->label(fn ($record) => filled($record->nomor_spd) ? 'Edit SPD' : 'Edit ST'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_download_st_docx')
                        ->label('Download Semua Surat Tugas (.zip Word)')
                        ->icon(Heroicon::OutlinedDocumentArrowDown)
                        ->action(function (EloquentCollection $records) {
                            $stList = $records->load('suratTugas.suratKeluar', 'suratTugas.peserta.user')
                                ->pluck('suratTugas')
                                ->filter()
                                ->unique('id')
                                ->values();

                            return SuratTugasDokumenController::downloadZipSuratTugas($stList, 'docx');
                        }),
                    BulkAction::make('bulk_download_st_pdf')
                        ->label('Download Semua Surat Tugas (.zip PDF)')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->action(function (EloquentCollection $records) {
                            $stList = $records->load('suratTugas.suratKeluar', 'suratTugas.peserta.user')
                                ->pluck('suratTugas')
                                ->filter()
                                ->unique('id')
                                ->values();

                            return SuratTugasDokumenController::downloadZipSuratTugas($stList, 'pdf');
                        }),
                    BulkAction::make('bulk_download_spd_pdf')
                        ->label('Download Semua SPD (.zip PDF)')
                        ->icon(Heroicon::OutlinedPrinter)
                        ->action(function (EloquentCollection $records) {
                            $pesertaList = $records->load('suratTugas.suratKeluar', 'user')
                                ->filter(fn ($p) => filled($p->nomor_spd));

                            return SuratTugasDokumenController::downloadZipSpd($pesertaList, 'pdf');
                        }),
                ]),
            ]);
    }

    public static function allParticipantsHaveField(callable $get, string $field): bool
    {
        $list = collect($get('peserta_list') ?? [])
            ->filter(fn ($r) => filled($r['user_id'] ?? null) || filled($r['nama_mitra'] ?? null));

        if ($list->isEmpty()) {
            return false;
        }

        return $list->every(fn ($r) => ($r['tipe_peserta'] ?? 'PEGAWAI') === 'MITRA' && filled($r[$field] ?? null));
    }

    public static function hasPegawaiPeserta(callable $get): bool
    {
        $list = $get('peserta_list') ?? [];
        if (empty($list)) {
            return true;
        }

        return collect($list)->contains(fn ($row) => ($row['tipe_peserta'] ?? 'PEGAWAI') === 'PEGAWAI');
    }

    public static function buildPreviewSuratTugasList(callable $get): array
    {
        $kode = $get('kode_arsip') ?: 'KP.650';
        $tglDefault = $get('tanggal_surat') ? \Carbon\Carbon::parse($get('tanggal_surat')) : now();
        $svc = app(PenomoranService::class);
        $lastSt = (int) (UrutanNomor::query()
            ->where('jenis_urutan', 'SURAT_BERSAMA')
            ->where('tahun', $tglDefault->year)
            ->value('nomor_terakhir') ?? 0);

        $rows = collect($get('peserta_list') ?? [])
            ->filter(fn (array $row) => filled($row['user_id'] ?? null) || filled($row['nama_mitra'] ?? null))
            ->values();

        $pegawaiRows = $rows->filter(fn ($r) => ($r['tipe_peserta'] ?? 'PEGAWAI') === 'PEGAWAI')->values();
        $mitraRows = $rows->filter(fn ($r) => ($r['tipe_peserta'] ?? 'PEGAWAI') !== 'PEGAWAI')->values();

        $items = [];
        $stOffset = 0;

        if ($pegawaiRows->isNotEmpty() || $mitraRows->isEmpty()) {
            $st = static::buildPreviewSuratTugas($get);
            $nomorSt = $svc->formatNomor('Surat Tugas', $lastSt + (++$stOffset), $kode, $tglDefault->year);
            $st->setRelation('suratKeluar', new SuratKeluar(['nomor_lengkap' => $nomorSt]));
            if ($pegawaiRows->isNotEmpty()) {
                $st->setRelation('peserta', $st->peserta->filter(fn ($p) => filled($p->nomor_spd) || filled($p->user_id))->values());
            }
            $label = $pegawaiRows->count() > 1
                ? 'Pegawai (' . $pegawaiRows->count() . ' orang) — ' . $nomorSt
                : ($st->peserta->first()?->nama_lengkap ?? 'Surat Tugas') . ' — ' . $nomorSt;
            $items[] = ['label' => $label, 'st' => $st];
        }

        foreach ($mitraRows as $idx => $row) {
            $tglMitra = ! empty($row['tanggal_surat']) ? \Carbon\Carbon::parse($row['tanggal_surat']) : $tglDefault;
            $nomorSt = $svc->formatNomor('Surat Tugas', $lastSt + (++$stOffset), $kode, $tglMitra->year);
            $stMitra = new SuratTugas([
                'tanggal_surat' => $tglMitra,
                'jenis' => $get('jenis') ?: 'Perjadin Organik Dalam Kota',
                'menimbang' => filled($row['menimbang'] ?? null) ? $row['menimbang'] : $get('menimbang'),
                'tugas' => filled($row['tugas'] ?? null) ? $row['tugas'] : ($get('tugas') ?: '-'),
                'tujuan' => filled($row['tujuan'] ?? null) ? $row['tujuan'] : ($get('tujuan') ?: '-'),
            ]);
            $stMitra->setRelation('suratKeluar', new SuratKeluar(['nomor_lengkap' => $nomorSt]));

            $p = new SuratTugasPeserta([
                'nama_mitra' => $row['nama_mitra'] ?? 'Mitra',
                'jabatan' => $row['jabatan'] ?? 'Mitra Statistik',
            ]);
            $p->setRelation('suratTugas', $stMitra);
            $stMitra->setRelation('peserta', collect([$p]));

            $items[] = [
                'label' => ($idx + 1) . '. ' . ($row['nama_mitra'] ?? 'Mitra') . ' — ' . $nomorSt,
                'st' => $stMitra,
            ];
        }

        return $items;
    }

    public static function renderPreviewSwitcher(array $items, string $selectLabel): HtmlString
    {
        $openNewTabBtn = '<button type="button" '
            . 'x-on:click="const frames = $el.closest(\'.sipada-preview-wrap\').querySelectorAll(\'iframe[data-preview-idx]\'); '
            . 'let target = frames[0]; frames.forEach(f => { if (Number(f.dataset.previewIdx) === active) target = f; }); '
            . 'if (target) { const w = window.open(\'\', \'_blank\'); if (w) { w.document.open(); w.document.write(target.getAttribute(\'srcdoc\') || \'\'); w.document.close(); } }" '
            . 'class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 shrink-0">'
            . 'Buka di Tab Baru'
            . '</button>';

        if (count($items) <= 1) {
            $html = $items[0]['html'] ?? '';

            return new HtmlString(
                '<div x-data="{ active: 0 }" class="sipada-preview-wrap space-y-2">'
                . '<div class="flex justify-end">' . $openNewTabBtn . '</div>'
                . '<iframe data-preview-idx="0" srcdoc="' . e($html) . '" '
                . 'style="width:100%; height:calc(100vh - 250px); min-height:260px; border:1px solid #323639; border-radius:8px; background:#525659;"></iframe>'
                . '</div>'
            );
        }

        $options = collect($items)->map(fn ($item, $i) => '<option value="' . $i . '">' . e($item['label']) . '</option>')->implode('');
        $frames = collect($items)->map(function ($item, $i) {
            return '<div x-show="active === ' . $i . '" x-cloak>'
                . '<iframe data-preview-idx="' . $i . '" srcdoc="' . e($item['html']) . '" '
                . 'style="width:100%; height:calc(100vh - 275px); min-height:260px; border:1px solid #323639; border-radius:8px; background:#525659;"></iframe>'
                . '</div>';
        })->implode('');

        return new HtmlString(
            '<div x-data="{ active: 0 }" class="sipada-preview-wrap space-y-3">'
            . '<div class="flex flex-wrap items-center gap-3 p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60">'
            . '<label class="text-xs font-semibold text-slate-700 dark:text-slate-200">' . e($selectLabel) . ':</label>'
            . '<select x-model.number="active" class="flex-1 min-w-[240px] rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-3 py-1.5 text-sm text-slate-800 dark:text-slate-100">'
            . $options
            . '</select>'
            . $openNewTabBtn
            . '</div>'
            . $frames
            . '</div>'
        );
    }

    public static function buildPreviewSuratTugas(callable $get): SuratTugas
    {
        $kode = $get('kode_arsip') ?: 'KP.650';
        $tgl = $get('tanggal_surat') ? \Carbon\Carbon::parse($get('tanggal_surat')) : now();
        $svc = app(PenomoranService::class);
        $nomorSt = $svc->pratinjauFormat('Surat Tugas', $kode, $tgl->year);
        $lastSpd = (int) (UrutanNomor::query()
            ->where('jenis_urutan', 'SPD')
            ->where('tahun', $tgl->year)
            ->value('nomor_terakhir') ?? 0);

        $st = new SuratTugas([
            'tanggal_surat' => $tgl,
            'jenis' => $get('jenis') ?: 'Perjadin Organik Dalam Kota',
            'sumber_anggaran' => $get('sumber_anggaran') ?: 'DIPA',
            'mak' => $get('mak') ?: '-',
            'menimbang' => $get('menimbang'),
            'tugas' => $get('tugas') ?: '-',
            'tujuan' => $get('tujuan') ?: '-',
            'tempat_berangkat' => $get('tempat_berangkat') ?: 'Kota Lubuk Linggau',
            'tempat_kembali' => $get('tempat_kembali') ?: 'Kota Lubuk Linggau',
            'angkutan' => $get('angkutan') ?: 'Kendaraan Umum',
            'tanggal_mulai' => $get('tanggal_mulai') ?: $tgl,
            'tanggal_selesai' => $get('tanggal_selesai') ?: $tgl,
        ]);

        $sk = new SuratKeluar(['nomor_lengkap' => $nomorSt]);
        $st->setRelation('suratKeluar', $sk);

        $spdOffset = 0;
        $pesertaCollection = collect($get('peserta_list') ?? [])
            ->filter(fn (array $row) => filled($row['user_id'] ?? null) || filled($row['nama_mitra'] ?? null))
            ->values()
            ->map(function (array $row) use ($st, $svc, $kode, $tgl, $lastSpd, &$spdOffset) {
                $isPegawai = ($row['tipe_peserta'] ?? 'PEGAWAI') === 'PEGAWAI';
                $nomorSpd = $isPegawai ? $svc->formatSpd($lastSpd + (++$spdOffset), $kode, $tgl->year) : null;
                $p = new SuratTugasPeserta([
                    'user_id' => $row['user_id'] ?? null,
                    'nama_mitra' => $row['nama_mitra'] ?? null,
                    'nip' => $row['nip'] ?? null,
                    'golongan' => $row['golongan'] ?? null,
                    'jabatan' => $row['jabatan'] ?? null,
                    'nomor_spd' => $nomorSpd,
                ]);
            if (! empty($row['user_id']) && ($u = User::find($row['user_id']))) {
                $p->setRelation('user', $u);
            }
            $p->setRelation('suratTugas', $st);

            return $p;
        });

        $st->setRelation('peserta', $pesertaCollection);

        return $st;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuratTugas::route('/'),
            'create' => CreateSuratTugas::route('/buat'),
            'view' => ViewSuratTugas::route('/{record}'),
            'edit' => EditSuratTugas::route('/{record}/edit'),
        ];
    }
}
