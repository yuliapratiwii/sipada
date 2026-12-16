<?php

namespace App\Filament\Resources\SuratTugasResource\Pages;

use App\Filament\Resources\SuratTugasResource;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewSuratTugas extends ViewRecord
{
    protected static string $resource = SuratTugasResource::class;

    protected function getHeaderActions(): array
    {
        return [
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
        ]);
    }
}
