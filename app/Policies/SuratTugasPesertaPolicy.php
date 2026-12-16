<?php

namespace App\Policies;

use App\Models\SuratTugasPeserta;
use App\Models\User;

class SuratTugasPesertaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI', 'KEPALA']);
    }

    public function view(User $user, SuratTugasPeserta $peserta): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['PEGAWAI', 'ADMIN_TU']);
    }

    public function update(User $user, SuratTugasPeserta $peserta): bool
    {
        return $user->hasAnyRole(['PEGAWAI', 'ADMIN_TU']);
    }

    public function delete(User $user, SuratTugasPeserta $peserta): bool
    {
        return false;
    }
}
