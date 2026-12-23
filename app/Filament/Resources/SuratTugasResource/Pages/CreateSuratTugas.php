<?php

namespace App\Filament\Resources\SuratTugasResource\Pages;

use App\Filament\Resources\SuratTugasResource;
use App\Services\PenomoranService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateSuratTugas extends CreateRecord
{
    protected static string $resource = SuratTugasResource::class;

    protected static ?string $title = 'Buat Surat Tugas + SPD';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $tglSurat = $data['tanggal_surat'] ?? now()->toDateString();
        $data['tanggal_mulai'] ??= $tglSurat;
        $data['tanggal_selesai'] ??= $tglSurat;

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $peserta = $data['peserta_list'] ?? [];
        unset($data['peserta_list']);

        $suratTugas = app(PenomoranService::class)->terbitkanSuratTugas(
            $data,
            $peserta,
            auth()->id(),
            request()->ip()
        );

        $batchIds = $suratTugas->getAttribute('batch_surat_tugas_ids') ?? [];
        if (count($batchIds) > 1) {
            session()->put('batch_surat_tugas_ids', $batchIds);
        } else {
            session()->forget('batch_surat_tugas_ids');
        }

        return $suratTugas->peserta()->firstOrFail();
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Data Surat Tugas & SPD Tersimpan!')
            ->body('Setiap peserta telah dicatat pada barisnya masing-masing.');
    }

    protected function onValidationError(ValidationException $exception): void
    {
        Notification::make()
            ->warning()
            ->title('Kolom wajib belum diisi')
            ->body('Silakan lengkapi kolom bertanda (*) yang ditandai merah terlebih dahulu.')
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
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
