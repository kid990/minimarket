<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a listing of the store users.
     */
    public function index(): Response
    {
        return Inertia::render('Users/Index', [
            'users' => User::query()
                ->where('tienda_id', auth()->user()->tienda_id)
                ->orderBy('name')
                ->paginate(15)
                ->through(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->rol,
                    'created_at' => $user->created_at,
                ]),
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): Response
    {
        return Inertia::render('Users/Create');
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($data['role'] === User::ROLE_CASHIER) {
            $this->ensureCashierLimit();
        }

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'rol' => $data['role'],
            'tienda_id' => auth()->user()->tienda_id,
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario creado exitosamente.');
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): Response
    {
        $this->ensureSameTenant($user);

        return Inertia::render('Users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->rol,
            ],
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->ensureSameTenant($user);

        $data = $request->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        // Un administrador no puede quitarse a sí mismo el rol.
        if ($user->is(auth()->user())) {
            unset($data['role']);
        } elseif (($data['role'] ?? null) === User::ROLE_CASHIER && ! $user->isCashier()) {
            $this->ensureCashierLimit($user);
        }

        if (isset($data['role'])) {
            $data['rol'] = $data['role'];
            unset($data['role']);
        }

        $user->update($data);

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario actualizado exitosamente.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->ensureSameTenant($user);

        if ($user->is(auth()->user())) {
            return redirect()
                ->route('usuarios.index')
                ->with('error', 'No puedes eliminar tu propio usuario.');
        }

        $user->delete();

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Usuario eliminado exitosamente.');
    }

    /**
     * Ensure the store has not reached its cashier limit.
     */
    private function ensureCashierLimit(?User $ignoring = null): void
    {
        $limit = auth()->user()->tienda->max_cajeros;

        $count = User::query()
            ->where('tienda_id', auth()->user()->tienda_id)
            ->where('rol', User::ROLE_CASHIER)
            ->when($ignoring?->id, fn ($query, $id) => $query->whereKeyNot($id))
            ->count();

        if ($count >= $limit) {
            throw ValidationException::withMessages([
                'role' => "La tienda alcanzó el límite de {$limit} cajeros. Pide al administrador de la plataforma que lo amplíe.",
            ]);
        }
    }

    /**
     * Ensure the user belongs to the authenticated user's store.
     */
    private function ensureSameTenant(User $user): void
    {
        abort_unless($user->tienda_id === auth()->user()->tienda_id, 404);
    }
}
