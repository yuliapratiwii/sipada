<?php

namespace App\Filament\Resources\SuratKeluarResource\Pages;

use App\Filament\Resources\SuratKeluarResource;
use App\Models\AuditLog;
use App\Models\SuratKeluar;
use App\Services\PenomoranService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class ViewSuratKeluar extends ViewRecord
{
    protected static string $resource = SuratKeluarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('preview_tab_baru')
                    ->label('Pratinjau A4')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn () => route('surat-keluar.cetak', $this->record), true),

                Action::make('print_langsung')
                    ->label('Print')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn () => route('surat-keluar.cetak', ['suratKeluar' => $this->record, 'print' => 1]), true),

                Action::make('cetak_pdf')
                    ->label('Download PDF')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn () => route('surat-keluar.pdf', $this->record), true),

                Action::make('unduh_docx')
                    ->label('Download Word (.docx)')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->url(fn () => route('surat-keluar.docx', $this->record), true),
            ])
                ->label('Dokumen Surat')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('primary')
                ->button()
                ->visible(fn () => filled($this->record->isi_surat)),

            Action::make('salin_nomor')
                ->label('Salin Nomor')
                ->icon(Heroicon::OutlinedClipboardDocument)
                ->color('primary')
                ->extraAttributes(fn () => [
                    'x-on:click' => "navigator.clipboard.writeText('" . addslashes($this->record->nomor_lengkap) . "'); new FilamentNotification().title('Nomor berhasil disalin').success().send()",
                ]),

            Action::make('tandai_terkirim')
                ->label('Tandai Terkirim')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn () => ! in_array($this->record->status, [SuratKeluar::STATUS_TERKIRIM, SuratKeluar::STATUS_VOID], true)
                    && (auth()->user()?->can('update', $this->record) ?? false))
                ->action(function () {
                    $this->record->update(['status' => SuratKeluar::STATUS_TERKIRIM]);
                    AuditLog::record('TERKIRIM_SURAT_KELUAR', 'surat_keluar', $this->record->id);
                    Notification::make()->title('Surat ditandai terkirim')->success()->send();
                }),

            Action::make('void')
                ->label('VOID Nomor')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('danger')
                ->visible(fn () => auth()->user()?->can('void', $this->record) ?? false)
                ->form([
                    Textarea::make('alasan_void')->label('Alasan VOID')->required()->minLength(5),
                ])
                ->action(function (array $data) {
                    app(PenomoranService::class)->voidSuratKeluar(
                        $this->record,
                        $data['alasan_void'],
                        auth()->id(),
                        request()->ip()
                    );
                    Notification::make()->title('Nomor telah di-VOID')->warning()->send();
                }),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Nomor & Surat')
                ->columns(3)
                ->schema([
                    TextEntry::make('nomor_lengkap')
                        ->label('Nomor Surat')
                        ->copyable()
                        ->extraAttributes(['class' => 'font-mono-nomor text-lg font-bold text-blue-700']),
                    TextEntry::make('jenis')->label('Jenis Surat'),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->color(fn (string $state) => match ($state) {
                            SuratKeluar::STATUS_TERKIRIM, SuratKeluar::STATUS_DITANDATANGANI => 'success',
                            SuratKeluar::STATUS_DRAF_NOMOR, SuratKeluar::STATUS_MENUNGGU_TTD => 'warning',
                            SuratKeluar::STATUS_VOID => 'danger',
                            default => 'gray',
                        }),
                    TextEntry::make('tanggal_surat')->label('Tanggal Surat')->date('d M Y'),
                    TextEntry::make('kode_arsip')->label('Kode Arsip')->extraAttributes(['class' => 'font-mono-nomor']),
                    TextEntry::make('penyusun.name')->label('Penyusun')->default(fn ($record) => $record->penyusun_nama ?? '-'),
                    TextEntry::make('alamat_tujuan')->label('Alamat Tujuan')->columnSpan(3),
                    TextEntry::make('perihal')->label('Perihal')->columnSpan(3),
                    TextEntry::make('alasan_void')
                        ->label('Alasan VOID')
                        ->visible(fn ($record) => $record->status === SuratKeluar::STATUS_VOID)
                        ->columnSpan(3),
                ]),

            Section::make('Pratinjau Dokumen Surat (A4)')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->visible(fn ($record) => filled($record->isi_surat))
                ->headerActions([
                    ActionGroup::make([
                        Action::make('preview_section_tab')
                            ->label('Buka di Tab Baru')
                            ->icon(Heroicon::OutlinedEye)
                            ->url(fn ($record) => route('surat-keluar.cetak', $record), true),
                        Action::make('print_preview_section')
                            ->label('Print')
                            ->icon(Heroicon::OutlinedPrinter)
                            ->url(fn ($record) => route('surat-keluar.cetak', ['suratKeluar' => $record, 'print' => 1]), true),
                        Action::make('pdf_preview_section')
                            ->label('Download PDF')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->url(fn ($record) => route('surat-keluar.pdf', $record), true),
                        Action::make('word_preview_section')
                            ->label('Download Word (.docx)')
                            ->icon(Heroicon::OutlinedDocumentArrowDown)
                            ->url(fn ($record) => route('surat-keluar.docx', $record), true),
                    ])
                        ->label('Unduh / Print')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->button()
                        ->color('gray'),
                ])
                ->schema([
                    TextEntry::make('preview_dokumen')
                        ->label('')
                        ->state(fn ($record) => new HtmlString(
                            '<iframe src="' . e(route('surat-keluar.cetak', ['suratKeluar' => $record, 'embed' => 1])) . '" ' .
                            'style="width:100%; height:920px; border:1px solid #323639; border-radius:8px; background:#525659;"></iframe>'
                        )),
                ]),

            Section::make('Riwayat Audit')
                ->schema([
                    TextEntry::make('riwayat_audit')
                        ->label('')
                        ->state(function ($record) {
                            $logs = AuditLog::query()
                                ->with('user')
                                ->where('entitas', 'surat_keluar')
                                ->where('entitas_id', $record->id)
                                ->latest('created_at')
                                ->get();
                            if ($logs->isEmpty()) {
                                return 'Belum ada catatan audit.';
                            }

                            return $logs->map(fn ($l) => sprintf(
                                '%s — %s oleh %s',
                                $l->created_at?->format('d M Y H:i'),
                                $l->aksi,
                                $l->user?->name ?? 'Sistem'
                            ))->implode("\n");
                        })
                        ->markdown(),
                ]),
        ]);
    }
}
