<?php

namespace App\Policies;

use App\Models\SuratMasuk;
use App\Models\User;

class SuratMasukPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI', 'KEPALA']);
    }

    public function view(User $user, SuratMasuk $suratMasuk): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI']);
    }

    public function update(User $user, SuratMasuk $suratMasuk): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI']);
    }

    public function disposisi(User $user, SuratMasuk $suratMasuk): bool
    {
        return $user->hasRole('KEPALA');
    }

    public function delete(User $user, SuratMasuk $suratMasuk): bool
    {
        return false;
    }
}
