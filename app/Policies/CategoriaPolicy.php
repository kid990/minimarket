<?php

namespace App\Policies;

use App\Models\Categoria;
use App\Models\User;

class CategoriaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Categoria $categoria): bool
    {
        return $user->tienda_id === $categoria->tienda_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Categoria $categoria): bool
    {
        return $user->tienda_id === $categoria->tienda_id;
    }

    public function delete(User $user, Categoria $categoria): bool
    {
        return $user->tienda_id === $categoria->tienda_id;
    }
}
