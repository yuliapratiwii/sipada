<?php

namespace App\Filament\Resources\SuratKeluarResource\Pages;

use App\Filament\Resources\SuratKeluarResource;
use App\Services\PenomoranService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSuratKeluar extends CreateRecord
{
    protected static string $resource = SuratKeluarResource::class;

    protected static ?string $title = 'Ambil Nomor Surat Keluar';

    protected function handleRecordCreation(array $data): Model
    {
        return app(PenomoranService::class)->terbitkanSuratKeluar(
            $data,
            auth()->id(),
            request()->ip()
        );
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Nomor Surat Berhasil Diterbitkan!')
            ->body('Nomor: ' . $this->record->nomor_lengkap);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record, 'baru' => 1]);
    }
}
