<?php

namespace App\Policies;

use App\Models\SuratTugas;
use App\Models\User;

class SuratTugasPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI', 'KEPALA']);
    }

    public function view(User $user, SuratTugas $suratTugas): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['PEGAWAI', 'ADMIN_TU']);
    }

    public function update(User $user, SuratTugas $suratTugas): bool
    {
        return $user->hasAnyRole(['PEGAWAI', 'ADMIN_TU']);
    }

    public function delete(User $user, SuratTugas $suratTugas): bool
    {
        return false;
    }
}
