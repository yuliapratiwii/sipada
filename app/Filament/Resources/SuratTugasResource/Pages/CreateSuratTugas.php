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

    protected function getCreateFormAction(): \Filament\Actions\Action
    {
        return parent::getCreateFormAction()
            ->disabled(fn () => ! $this->isFormReady())
            ->tooltip(fn () => $this->isFormReady() ? null : 'Lengkapi semua kolom wajib (*) terlebih dahulu');
    }

    public function isFormReady(): bool
    {
        $data = $this->data ?? [];
        if (blank($data['jenis'] ?? null) || blank($data['tanggal_surat'] ?? null) || blank($data['kode_arsip'] ?? null)) {
            return false;
        }

        $peserta = collect($data['peserta_list'] ?? []);
        if ($peserta->isEmpty()) {
            return false;
        }

        $hasPegawai = false;
        $allHaveTugas = true;

        foreach ($peserta as $row) {
            $isPegawai = ($row['tipe_peserta'] ?? 'PEGAWAI') === 'PEGAWAI';
            if ($isPegawai) {
                $hasPegawai = true;
                if (blank($row['user_id'] ?? null) || blank($row['nama_mitra'] ?? null)) {
                    return false;
                }
                $allHaveTugas = false;
            } else {
                if (blank($row['nama_mitra'] ?? null)) {
                    return false;
                }
                if (blank($row['tugas'] ?? null)) {
                    $allHaveTugas = false;
                }
            }
        }

        if (! $allHaveTugas && blank($data['tugas'] ?? null)) {
            return false;
        }

        if ($hasPegawai && (blank($data['tujuan'] ?? null) || blank($data['tempat_berangkat'] ?? null) || blank($data['tempat_kembali'] ?? null))) {
            return false;
        }

        return true;
    }

    protected function onValidationError(ValidationException $exception): void
    {
        Notification::make()
            ->warning()
            ->title('Kolom wajib belum diisi')
            ->body('Silakan lengkapi semua kolom bertanda (*) terlebih dahulu sebelum menyimpan Surat Tugas & SPD.')
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
