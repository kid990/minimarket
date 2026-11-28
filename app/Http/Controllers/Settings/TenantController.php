<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\TenantUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    /**
     * Show the tenant settings form.
     */
    public function edit(): Response
    {
        $tienda = auth()->user()->tienda;

        return Inertia::render('settings/Tenant', [
            'tenant' => [
                'id' => $tienda->id,
                'name' => $tienda->nombre,
                'email' => $tienda->email,
                'phone' => $tienda->telefono,
                'address' => $tienda->direccion,
            ],
        ]);
    }

    /**
     * Update the tenant data.
     */
    public function update(TenantUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();

        auth()->user()->tienda->update([
            'nombre' => $data['name'],
            'email' => $data['email'],
            'telefono' => $data['phone'] ?? null,
            'direccion' => $data['address'] ?? null,
        ]);

        return redirect()
            ->route('mi-tienda.edit')
            ->with('success', 'Datos de la tienda actualizados exitosamente.');
    }
}
