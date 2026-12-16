<?php

namespace App\Filament\Resources\SuratMasukResource\Pages;

use App\Filament\Resources\SuratMasukResource;
use App\Services\PenomoranService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSuratMasuk extends CreateRecord
{
    protected static string $resource = SuratMasukResource::class;

    protected static ?string $title = 'Catat Surat Masuk';

    protected function handleRecordCreation(array $data): Model
    {
        return app(PenomoranService::class)->catatSuratMasuk(
            $data,
            auth()->id(),
            request()->ip()
        );
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Surat Masuk Tercatat')
            ->body('Nomor Agenda: #' . $this->record->no_agenda . '/' . $this->record->tahun);
    }
}
