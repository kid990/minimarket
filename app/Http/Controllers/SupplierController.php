<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Proveedor;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('Suppliers/Index', [
            'suppliers' => Proveedor::query()
                ->where('tienda_id', auth()->user()->tienda_id)
                ->latest()
                ->paginate(15)
                ->through(fn (Proveedor $proveedor) => [
                    'id' => $proveedor->id,
                    'name' => $proveedor->nombre,
                    'email' => $proveedor->email,
                    'phone' => $proveedor->telefono,
                    'contact_person' => $proveedor->contacto,
                    'payment_terms' => $proveedor->condiciones_pago,
                    'is_active' => $proveedor->activo,
                ]),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Suppliers/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SupplierRequest $request): RedirectResponse
    {
        Proveedor::create($this->attributes($request->validated()) + [
            'tienda_id' => auth()->user()->tienda_id,
        ]);

        return redirect()
            ->route('proveedores.index')
            ->with('success', 'Proveedor creado exitosamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Proveedor $supplier): Response
    {
        $this->authorize('view', $supplier);

        return Inertia::render('Suppliers/Show', [
            'supplier' => [
                ...$this->toArray($supplier),
                'address' => $supplier->direccion,
                'tax_id' => $supplier->ruc,
                'created_at' => $supplier->created_at,
                'updated_at' => $supplier->updated_at,
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Proveedor $supplier): Response
    {
        $this->authorize('update', $supplier);

        return Inertia::render('Suppliers/Edit', [
            'supplier' => [
                ...$this->toArray($supplier),
                'address' => $supplier->direccion,
                'tax_id' => $supplier->ruc,
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SupplierRequest $request, Proveedor $supplier): RedirectResponse
    {
        $this->authorize('update', $supplier);

        $supplier->update($this->attributes($request->validated()));

        return redirect()
            ->route('proveedores.index')
            ->with('success', 'Proveedor actualizado exitosamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Proveedor $supplier): RedirectResponse
    {
        $this->authorize('delete', $supplier);

        $supplier->delete();

        return redirect()
            ->route('proveedores.index')
            ->with('success', 'Proveedor eliminado exitosamente.');
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Proveedor $proveedor): array
    {
        return [
            'id' => $proveedor->id,
            'name' => $proveedor->nombre,
            'email' => $proveedor->email,
            'phone' => $proveedor->telefono,
            'contact_person' => $proveedor->contacto,
            'payment_terms' => $proveedor->condiciones_pago,
            'is_active' => $proveedor->activo,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'nombre' => $data['name'],
            'email' => $data['email'],
            'telefono' => $data['phone'] ?? null,
            'contacto' => $data['contact_person'] ?? null,
            'direccion' => $data['address'] ?? null,
            'ruc' => $data['tax_id'] ?? null,
            'condiciones_pago' => $data['payment_terms'] ?? null,
            'activo' => $data['is_active'] ?? true,
        ];
    }
}
