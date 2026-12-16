<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\PengaturanPage;
use App\Filament\Resources\SuratKeluarResource;
use App\Filament\Resources\SuratMasukResource;
use App\Filament\Resources\SuratTugasResource;
use App\Models\AuditLog;
use App\Models\SuratTugas;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class AktivitasTerakhirTable extends TableWidget
{
    protected static ?string $heading = '10 Aktivitas Terakhir';

    protected int|string|array $columnSpan = 'full';

    public static function resolveUrl(AuditLog $record): ?string
    {
        if ($record->entitas === 'surat_keluar' && $record->entitas_id) {
            return SuratKeluarResource::getUrl('view', ['record' => $record->entitas_id]);
        }
        if ($record->entitas === 'surat_masuk' && $record->entitas_id) {
            return SuratMasukResource::getUrl('view', ['record' => $record->entitas_id]);
        }
        if ($record->entitas === 'surat_tugas' && $record->entitas_id) {
            $pesertaId = SuratTugas::query()->find($record->entitas_id)?->peserta()->value('id');

            return $pesertaId
                ? SuratTugasResource::getUrl('view', ['record' => $pesertaId])
                : SuratTugasResource::getUrl('index');
        }
        if ($record->entitas === 'pengaturan' && (auth()->user()?->hasRole('ADMIN_TU') ?? false)) {
            return PengaturanPage::getUrl();
        }

        return null;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AuditLog::query()->with('user')->latest('created_at')->limit(10)
            )
            ->paginated(false)
            ->recordUrl(fn (AuditLog $record) => static::resolveUrl($record))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->default('Sistem'),
                TextColumn::make('aksi')
                    ->label('Aksi')
                    ->badge()
                    ->color(fn (string $state) => match (true) {
                        str_contains($state, 'VOID') => 'danger',
                        str_contains($state, 'TTD') => 'success',
                        str_contains($state, 'MASUK') => 'info',
                        default => 'primary',
                    }),
                TextColumn::make('entitas')
                    ->label('Entitas'),
                TextColumn::make('detail')
                    ->label('Ringkasan')
                    ->formatStateUsing(fn ($state) => is_array($state)
                        ? ($state['nomor_lengkap'] ?? $state['nomor_surat_tugas'] ?? $state['no_agenda'] ?? json_encode($state, JSON_UNESCAPED_UNICODE))
                        : (string) $state)
                    ->limit(60),
            ])
            ->recordActions([
                Action::make('buka')
                    ->label('Buka')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (AuditLog $record) => static::resolveUrl($record))
                    ->visible(fn (AuditLog $record) => static::resolveUrl($record) !== null),
            ]);
    }
}
