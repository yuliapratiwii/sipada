<?php

namespace App\Filament\Resources\SuratTugasResource\Pages;

use App\Filament\Resources\SuratTugasResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class ViewSuratTugas extends ViewRecord
{
    protected static string $resource = SuratTugasResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('preview_surat_tugas')
                    ->label('Pratinjau A4')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn () => route('surat-tugas.cetak', $this->record->surat_tugas_id), true),
                Action::make('print_surat_tugas')
                    ->label('Print Surat Tugas')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn () => route('surat-tugas.cetak', ['suratTugas' => $this->record->surat_tugas_id, 'print' => 1]), true),
                Action::make('pdf_surat_tugas')
                    ->label('Download PDF')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn () => route('surat-tugas.pdf', $this->record->surat_tugas_id), true),
                Action::make('docx_surat_tugas')
                    ->label('Download Word (.docx)')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->url(fn () => route('surat-tugas.docx', $this->record->surat_tugas_id), true),
            ])
                ->label('Surat Tugas')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('primary')
                ->button()
                ->visible(fn () => (bool) $this->record->surat_tugas_id),

            ActionGroup::make([
                Action::make('preview_spd')
                    ->label('Pratinjau A4')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn () => route('spd.cetak', $this->record), true),
                Action::make('print_spd')
                    ->label('Print SPD')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn () => route('spd.cetak', ['peserta' => $this->record, 'print' => 1]), true),
                Action::make('pdf_spd')
                    ->label('Download PDF')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn () => route('spd.pdf', $this->record), true),
                Action::make('docx_spd')
                    ->label('Download Word (.docx)')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->url(fn () => route('spd.docx', $this->record), true),
            ])
                ->label('SPD')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('info')
                ->button()
                ->visible(fn () => filled($this->record->nomor_spd)),

            EditAction::make()->label('Edit Peserta & SPD'),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Peserta & Nomor SPD')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('nama_lengkap')->label('Nama'),
                    TextEntry::make('nip')->label('NIP')->placeholder('Mitra Statistik'),
                    TextEntry::make('jabatan')->label('Jabatan')->placeholder('-'),
                    TextEntry::make('nomor_urut_spd')
                        ->label('Urut SPD')
                        ->formatStateUsing(fn ($state) => $state ? '#' . str_pad((string) $state, 3, '0', STR_PAD_LEFT) : '-')
                        ->extraAttributes(['class' => 'font-mono-nomor']),
                    TextEntry::make('nomor_spd')
                        ->label('Nomor SPD')
                        ->copyable()
                        ->placeholder('Mitra (Tanpa SPD)')
                        ->extraAttributes(['class' => 'font-mono-nomor font-semibold text-blue-700'])
                        ->columnSpan(2),
                ]),

            Section::make('Detail Surat Tugas')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('suratTugas.no_urut')
                        ->label('No. Urut Tugas')
                        ->formatStateUsing(fn ($state) => $state ? '#' . $state : '-')
                        ->extraAttributes(['class' => 'font-mono-nomor font-semibold']),
                    TextEntry::make('suratTugas.suratKeluar.nomor_lengkap')
                        ->label('No. Surat Tugas')
                        ->copyable()
                        ->placeholder('Tanpa Nomor (Mitra)')
                        ->extraAttributes(['class' => 'font-mono-nomor font-semibold text-blue-700']),
                    TextEntry::make('suratTugas.jenis')->label('Jenis Surat Tugas'),
                    TextEntry::make('suratTugas.sumber_anggaran')->label('Sumber Anggaran'),
                    TextEntry::make('suratTugas.mak')->label('MAK')->extraAttributes(['class' => 'font-mono-nomor']),
                    TextEntry::make('suratTugas.tanggal_mulai')->label('Tanggal Mulai')->date('d M Y'),
                    TextEntry::make('suratTugas.tanggal_selesai')->label('Tanggal Selesai')->date('d M Y'),
                    TextEntry::make('suratTugas.tugas')->label('Uraian Tugas')->columnSpan(3),
                    TextEntry::make('suratTugas.tujuan')->label('Tujuan')->columnSpan(3),
                ]),

            Section::make('Pratinjau Dokumen Surat Tugas (A4)')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->visible(fn ($record) => (bool) $record->surat_tugas_id)
                ->headerActions([
                    ActionGroup::make([
                        Action::make('print_st_section')
                            ->label('Print')
                            ->icon(Heroicon::OutlinedPrinter)
                            ->url(fn ($record) => route('surat-tugas.cetak', ['suratTugas' => $record->surat_tugas_id, 'print' => 1]), true),
                        Action::make('pdf_st_section')
                            ->label('Download PDF')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->url(fn ($record) => route('surat-tugas.pdf', $record->surat_tugas_id), true),
                        Action::make('docx_st_section')
                            ->label('Download Word')
                            ->icon(Heroicon::OutlinedDocumentArrowDown)
                            ->url(fn ($record) => route('surat-tugas.docx', $record->surat_tugas_id), true),
                    ])
                        ->label('Unduh / Print')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->button()
                        ->color('gray'),
                ])
                ->schema([
                    TextEntry::make('preview_surat_tugas')
                        ->label('')
                        ->state(fn ($record) => new HtmlString(
                            '<iframe src="' . e(route('surat-tugas.cetak', ['suratTugas' => $record->surat_tugas_id, 'embed' => 1])) . '" ' .
                            'style="width:100%; height:920px; border:1px solid #323639; border-radius:8px; background:#525659;"></iframe>'
                        )),
                ]),

            Section::make('Pratinjau Dokumen SPD (A4)')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->visible(fn ($record) => filled($record->nomor_spd))
                ->headerActions([
                    ActionGroup::make([
                        Action::make('print_spd_section')
                            ->label('Print')
                            ->icon(Heroicon::OutlinedPrinter)
                            ->url(fn ($record) => route('spd.cetak', ['peserta' => $record, 'print' => 1]), true),
                        Action::make('pdf_spd_section')
                            ->label('Download PDF')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->url(fn ($record) => route('spd.pdf', $record), true),
                        Action::make('docx_spd_section')
                            ->label('Download Word')
                            ->icon(Heroicon::OutlinedDocumentArrowDown)
                            ->url(fn ($record) => route('spd.docx', $record), true),
                    ])
                        ->label('Unduh / Print')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->button()
                        ->color('gray'),
                ])
                ->schema([
                    TextEntry::make('preview_spd')
                        ->label('')
                        ->state(fn ($record) => new HtmlString(
                            '<iframe src="' . e(route('spd.cetak', ['peserta' => $record, 'embed' => 1])) . '" ' .
                            'style="width:100%; height:920px; border:1px solid #323639; border-radius:8px; background:#525659;"></iframe>'
                        )),
                ]),
        ]);
    }
}
