<?php

namespace App\Filament\Resources\SuratMasukResource\Pages;

use App\Filament\Resources\SuratMasukResource;
use App\Models\AuditLog;
use App\Models\SuratMasuk;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewSuratMasuk extends ViewRecord
{
    protected static string $resource = SuratMasukResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Surat Masuk')
                ->columns(3)
                ->schema([
                    TextEntry::make('no_agenda')
                        ->label('No. Agenda')
                        ->formatStateUsing(fn ($state, $record) => "#{$state}/{$record->tahun}")
                        ->extraAttributes(['class' => 'font-mono-nomor text-lg font-bold']),
                    TextEntry::make('kategori')->label('Kategori'),
                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->color(fn (string $state) => match ($state) {
                            SuratMasuk::STATUS_SELESAI => 'success',
                            SuratMasuk::STATUS_DIDISPOSISI, SuratMasuk::STATUS_DITINDAKLANJUTI => 'warning',
                            default => 'info',
                        }),
                    TextEntry::make('nomor_surat_pengirim')->label('Nomor Pengirim')->extraAttributes(['class' => 'font-mono-nomor']),
                    TextEntry::make('tanggal_surat')->label('Tanggal Surat')->date('d M Y'),
                    TextEntry::make('tanggal_diterima')->label('Tanggal Diterima')->date('d M Y'),
                    TextEntry::make('pengirim')->label('Pengirim')->columnSpan(2),
                    TextEntry::make('nama_penerima')->label('Nama Penerima'),
                    TextEntry::make('perihal')->label('Perihal')->columnSpan(3),
                    TextEntry::make('file_scan')
                        ->label('Berkas Scan PDF')
                        ->formatStateUsing(fn ($state) => $state ? 'Unduh / Lihat Scan PDF' : 'Belum ada file scan')
                        ->url(fn ($record) => $record->file_scan ? route('uploads.show', ['path' => $record->file_scan]) : null, true)
                        ->columnSpan(3),
                ]),

            Section::make('Riwayat Disposisi')
                ->schema([
                    TextEntry::make('disposisi_list')
                        ->label('')
                        ->state(function ($record) {
                            $items = $record->disposisi()->with(['dari', 'kepada'])->latest()->get();
                            if ($items->isEmpty()) {
                                return 'Belum ada disposisi.';
                            }

                            return $items->map(fn ($d) => sprintf(
                                '**%s** → **%s** (%s): %s',
                                $d->dari?->name ?? '-',
                                $d->kepada?->name ?? '-',
                                $d->created_at?->format('d M Y H:i'),
                                $d->instruksi
                            ))->implode("\n\n");
                        })
                        ->markdown(),
                ]),

            Section::make('Riwayat Audit')
                ->schema([
                    TextEntry::make('riwayat_audit')
                        ->label('')
                        ->state(function ($record) {
                            $logs = AuditLog::query()
                                ->with('user')
                                ->where('entitas', 'surat_masuk')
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
