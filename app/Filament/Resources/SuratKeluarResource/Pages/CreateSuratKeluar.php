<?php

namespace App\Filament\Resources\SuratKeluarResource\Pages;

use App\Filament\Resources\SuratKeluarResource;
use App\Services\PenomoranService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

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

    protected function onValidationError(ValidationException $exception): void
    {
        Notification::make()
            ->warning()
            ->title('Kolom wajib belum diisi')
            ->body('Silakan lengkapi kolom bertanda (*) yang ditandai merah sebelum menerbitkan nomor surat.')
            ->send();

        $this->js(<<<'JS'
            setTimeout(() => {
                const el = document.querySelector('[aria-invalid="true"], .fi-invalid, .fi-fo-field-wrp-error input, .fi-fo-field-wrp-error textarea, .fi-fo-field-wrp-error select');
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    el.focus?.({ preventScroll: true });
                }
            }, 80);
        JS);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record, 'baru' => 1]);
    }
}
