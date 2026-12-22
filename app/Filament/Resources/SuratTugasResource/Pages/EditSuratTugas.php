<?php

namespace App\Filament\Resources\SuratTugasResource\Pages;

use App\Filament\Resources\SuratTugasResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditSuratTugas extends EditRecord
{
    protected static string $resource = SuratTugasResource::class;

    protected static ?string $title = 'Edit Surat Tugas, Peserta & SPD';

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update($data);

        if ($record->suratTugas) {
            $record->suratTugas->update([
                'tanggal_surat' => $this->data['st_tanggal_surat'] ?? $record->suratTugas->tanggal_surat,
                'menimbang' => $this->data['st_menimbang'] ?? $record->suratTugas->menimbang,
                'tugas' => $this->data['st_tugas'] ?? $record->suratTugas->tugas,
                'tujuan' => $this->data['st_tujuan'] ?? $record->suratTugas->tujuan,
            ]);
        }

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
