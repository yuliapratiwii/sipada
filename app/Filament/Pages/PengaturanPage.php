<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\Pengaturan;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PengaturanPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan';

    protected static ?string $title = 'Pengaturan Sistem Penomoran';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.pengaturan-page';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Pengaturan::class) ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'kode_satker' => Pengaturan::getValue('kode_satker', '16740'),
            'tahun_aktif' => Pengaturan::getValue('tahun_aktif', '2026'),
            'digit_urut' => Pengaturan::getValue('digit_urut', '3'),
            'format_surat_keluar' => Pengaturan::getValue('format_surat_keluar', 'B-{urut}/{satker}/{kode_arsip}/{tahun}'),
            'format_nota_dinas' => Pengaturan::getValue('format_nota_dinas', 'ND-{urut}/{satker}/{kode_arsip}/{tahun}'),
            'format_sk' => Pengaturan::getValue('format_sk', 'SK-{urut}/{satker}/{kode_arsip}/{tahun}'),
            'format_bast' => Pengaturan::getValue('format_bast', 'BAST-{urut}/{satker}/{kode_arsip}/{tahun}'),
            'format_spd' => Pengaturan::getValue('format_spd', '{urut}/{satker}/SPD/{kode_arsip}/{tahun}'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identitas Satuan Kerja & Tahun Aktif')
                    ->columns(3)
                    ->schema([
                        TextInput::make('kode_satker')->label('Kode Satker')->required(),
                        TextInput::make('tahun_aktif')->label('Tahun Aktif')->numeric()->required(),
                        TextInput::make('digit_urut')->label('Jumlah Digit Urut')->numeric()->minValue(2)->maxValue(5)->required(),
                    ]),

                Section::make('Template Format Nomor')
                    ->description('Variabel yang tersedia: {urut}, {satker}, {kode_arsip}, {tahun}')
                    ->columns(2)
                    ->schema([
                        TextInput::make('format_surat_keluar')->label('Format Surat Keluar Umum')->required(),
                        TextInput::make('format_nota_dinas')->label('Format Nota Dinas')->required(),
                        TextInput::make('format_sk')->label('Format SK')->required(),
                        TextInput::make('format_bast')->label('Format BAST')->required(),
                        TextInput::make('format_spd')->label('Format SPD')->required()->columnSpan(2),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach ($state as $kunci => $nilai) {
            Pengaturan::setValue($kunci, (string) $nilai);
        }

        AuditLog::record('UPDATE_PENGATURAN', 'pengaturan', null, $state);

        Notification::make()
            ->success()
            ->title('Pengaturan berhasil disimpan')
            ->send();
    }
}
