<?php

namespace App\Policies;

use App\Models\Devolucion;
use App\Models\User;

class DevolucionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Devolucion $devolucion): bool
    {
        return $user->tienda_id === $devolucion->tienda_id;
    }

    public function create(User $user): bool
    {
        return true;
    }
}
