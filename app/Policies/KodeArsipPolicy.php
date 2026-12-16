<?php

namespace App\Policies;

use App\Models\KodeArsip;
use App\Models\User;

class KodeArsipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI', 'KEPALA']);
    }

    public function view(User $user, KodeArsip $kodeArsip): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI']);
    }

    public function update(User $user, KodeArsip $kodeArsip): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI']);
    }

    public function delete(User $user, KodeArsip $kodeArsip): bool
    {
        return $user->hasAnyRole(['ADMIN_TU', 'PEGAWAI']);
    }
}
