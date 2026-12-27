<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Rapor;
use App\Models\User;

class RaporPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Rapor $rapor): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Ustadz) {
            $ustadz = $user->ustadz;

            return $ustadz !== null && $rapor->anggotaKelas?->kelas?->wali_kelas_id === $ustadz->id;
        }

        if ($user->role === UserRole::Wali) {
            $wali = $user->waliSantri;

            return $wali !== null
                && $rapor->isFinal()
                && $rapor->anggotaKelas?->santri?->wali_santri_id === $wali->id;
        }

        return false;
    }

    public function update(User $user, Rapor $rapor): bool
    {
        if (! $user->is_active || $rapor->isFinal()) {
            return false;
        }

        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($user->role === UserRole::Ustadz) {
            $ustadz = $user->ustadz;

            return $ustadz !== null && $rapor->anggotaKelas?->kelas?->wali_kelas_id === $ustadz->id;
        }

        return false;
    }

    public function unlock(User $user, Rapor $rapor): bool
    {
        return $user->is_active && $user->role === UserRole::Admin && $rapor->isFinal();
    }

    public function print(User $user, Rapor $rapor): bool
    {
        return $this->view($user, $rapor);
    }
}
