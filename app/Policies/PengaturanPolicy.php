<?php

namespace App\Policies;

use App\Models\Pengaturan;
use App\Models\User;

class PengaturanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('ADMIN_TU');
    }

    public function update(User $user, Pengaturan $pengaturan): bool
    {
        return $user->hasRole('ADMIN_TU');
    }
}
