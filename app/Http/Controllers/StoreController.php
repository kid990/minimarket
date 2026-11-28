<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRequest;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StoreController extends Controller
{
    /**
     * Display a listing of the stores.
     */
    public function index(): Response
    {
        return Inertia::render('Stores/Index', [
            'stores' => Tienda::query()
                ->withCount('cajeros')
                ->withCount('usuarios')
                ->orderBy('nombre')
                ->paginate(15)
                ->through(fn (Tienda $tienda) => [
                    'id' => $tienda->id,
                    'name' => $tienda->nombre,
                    'email' => $tienda->email,
                    'phone' => $tienda->telefono,
                    'is_active' => $tienda->activo,
                    'max_cashiers' => $tienda->max_cajeros,
                    'cashiers_count' => $tienda->cajeros_count,
                    'users_count' => $tienda->usuarios_count,
                ]),
        ]);
    }

    /**
     * Show the form for creating a new store.
     */
    public function create(): Response
    {
        return Inertia::render('Stores/Create');
    }

    /**
     * Store a newly created store and its administrator.
     */
    public function store(StoreRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $tienda = Tienda::create([
                'nombre' => $data['name'],
                'email' => $data['email'],
                'telefono' => $data['phone'] ?? null,
                'direccion' => $data['address'] ?? null,
                'activo' => $data['is_active'] ?? true,
                'max_cajeros' => $data['max_cashiers'],
            ]);

            User::create([
                'tienda_id' => $tienda->id,
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => $data['admin_password'],
                'rol' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ]);
        });

        return redirect()
            ->route('tiendas.index')
            ->with('success', 'Tienda creada exitosamente.');
    }

    /**
     * Show the form for editing the specified store.
     */
    public function edit(Tienda $store): Response
    {
        return Inertia::render('Stores/Edit', [
            'store' => [
                'id' => $store->id,
                'name' => $store->nombre,
                'email' => $store->email,
                'phone' => $store->telefono,
                'address' => $store->direccion,
                'is_active' => $store->activo,
                'max_cashiers' => $store->max_cajeros,
                'cashiers_count' => $store->cajeros()->count(),
            ],
        ]);
    }

    /**
     * Update the specified store.
     */
    public function update(StoreRequest $request, Tienda $store): RedirectResponse
    {
        $data = $request->validated();

        $store->update([
            'nombre' => $data['name'],
            'email' => $data['email'],
            'telefono' => $data['phone'] ?? null,
            'direccion' => $data['address'] ?? null,
            'max_cajeros' => $data['max_cashiers'],
            'activo' => $data['is_active'] ?? $store->activo,
        ]);

        return redirect()
            ->route('tiendas.index')
            ->with('success', 'Tienda actualizada exitosamente.');
    }

    /**
     * Deactivate the specified store without deleting its data.
     */
    public function destroy(Tienda $store): RedirectResponse
    {
        $store->update(['activo' => false]);

        return redirect()
            ->route('tiendas.index')
            ->with('success', 'Tienda desactivada. Sus datos se conservan.');
    }
}
