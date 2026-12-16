<?php

namespace App\Policies;

use App\Models\SuratKeluar;
use App\Models\User;

class SuratKeluarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI', 'KEPALA']);
    }

    public function view(User $user, SuratKeluar $suratKeluar): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['PEGAWAI', 'ADMIN_TU']);
    }

    public function update(User $user, SuratKeluar $suratKeluar): bool
    {
        return $user->hasAnyRole(['PEGAWAI', 'ADMIN_TU']) && $suratKeluar->status !== SuratKeluar::STATUS_VOID;
    }

    public function void(User $user, SuratKeluar $suratKeluar): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI']) && $suratKeluar->status !== SuratKeluar::STATUS_VOID;
    }

    public function sign(User $user, SuratKeluar $suratKeluar): bool
    {
        return $user->hasRole('KEPALA')
            && in_array($suratKeluar->status, [SuratKeluar::STATUS_DRAF_NOMOR, SuratKeluar::STATUS_MENUNGGU_TTD], true);
    }

    public function delete(User $user, SuratKeluar $suratKeluar): bool
    {
        return false;
    }
}
