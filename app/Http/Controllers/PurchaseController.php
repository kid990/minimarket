<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseRequest;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\Inventario\InventarioService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('Purchases/Index', [
            'purchases' => Compra::query()
                ->with('proveedor')
                ->where('tienda_id', auth()->user()->tienda_id)
                ->latest()
                ->paginate(15)
                ->through(fn (Compra $compra) => [
                    'id' => $compra->id,
                    'purchase_order_number' => $compra->numero_orden,
                    'supplier' => [
                        'id' => $compra->proveedor->id,
                        'name' => $compra->proveedor->nombre,
                    ],
                    'status' => $compra->estado,
                    'status_color' => $compra->estado_color,
                    'order_date' => $compra->fecha_orden->format('Y-m-d'),
                    'expected_delivery_date' => $compra->fecha_entrega_esperada?->format('Y-m-d'),
                    'total' => (float) $compra->total,
                    'inventario_procesado' => $compra->inventario_procesado,
                ]),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('Purchases/Create', [
            'suppliers' => $this->suppliers(),
            'products' => $this->products(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PurchaseRequest $request, InventarioService $inventario): RedirectResponse
    {
        $data = $request->validated();
        $items = $data['items'] ?? [];
        unset($data['items']);

        DB::transaction(function () use ($data, $items, $inventario) {
            $compra = Compra::create($this->attributes($data) + [
                'tienda_id' => auth()->user()->tienda_id,
            ]);

            if ($items !== []) {
                $this->syncItems($compra, $items);
            }

            $this->procesarInventario($compra, $inventario);
        });

        return redirect()
            ->route('compras.index')
            ->with('success', 'Orden de compra creada exitosamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Compra $purchase): Response
    {
        $this->authorize('view', $purchase);

        $purchase->load(['proveedor', 'detalles.producto']);

        return Inertia::render('Purchases/Show', [
            'purchase' => [
                'id' => $purchase->id,
                'purchase_order_number' => $purchase->numero_orden,
                'supplier' => [
                    'id' => $purchase->proveedor->id,
                    'name' => $purchase->proveedor->nombre,
                    'email' => $purchase->proveedor->email,
                    'phone' => $purchase->proveedor->telefono,
                ],
                'status' => $purchase->estado,
                'order_date' => $purchase->fecha_orden->format('Y-m-d'),
                'expected_delivery_date' => $purchase->fecha_entrega_esperada?->format('Y-m-d'),
                'actual_delivery_date' => $purchase->fecha_entrega_real?->format('Y-m-d'),
                'subtotal' => (float) $purchase->subtotal,
                'tax' => (float) $purchase->igv,
                'total' => (float) $purchase->total,
                'notes' => $purchase->notas,
                'reference_number' => $purchase->numero_referencia,
                'inventario_procesado' => $purchase->inventario_procesado,
                'items' => $purchase->detalles->map(fn ($item) => [
                    'id' => $item->id,
                    'product' => [
                        'id' => $item->producto->id,
                        'name' => $item->producto->nombre,
                        'sku' => $item->producto->sku,
                    ],
                    'quantity' => $item->cantidad,
                    'unit_price' => (float) $item->precio_unitario,
                    'total' => (float) $item->total,
                    'received_quantity' => $item->cantidad_recibida,
                ]),
                'created_at' => $purchase->created_at,
                'updated_at' => $purchase->updated_at,
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Compra $purchase): Response
    {
        $this->authorize('update', $purchase);

        $purchase->load('detalles');

        return Inertia::render('Purchases/Edit', [
            'purchase' => [
                'id' => $purchase->id,
                'purchase_order_number' => $purchase->numero_orden,
                'supplier_id' => $purchase->proveedor_id,
                'status' => $purchase->estado,
                'order_date' => $purchase->fecha_orden->format('Y-m-d'),
                'expected_delivery_date' => $purchase->fecha_entrega_esperada?->format('Y-m-d'),
                'actual_delivery_date' => $purchase->fecha_entrega_real?->format('Y-m-d'),
                'notes' => $purchase->notas,
                'reference_number' => $purchase->numero_referencia,
                'inventario_procesado' => $purchase->inventario_procesado,
                'items' => $purchase->detalles->map(fn (DetalleCompra $item) => [
                    'product_id' => $item->producto_id,
                    'quantity' => $item->cantidad,
                    'unit_price' => (float) $item->precio_unitario,
                    'received_quantity' => $item->cantidad_recibida,
                ]),
            ],
            'suppliers' => $this->suppliers(),
            'products' => $this->products(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PurchaseRequest $request, Compra $purchase, InventarioService $inventario): RedirectResponse
    {
        $this->authorize('update', $purchase);

        $data = $request->validated();
        $items = $data['items'] ?? [];
        unset($data['items']);

        DB::transaction(function () use ($purchase, $data, $items, $inventario) {
            $purchase->update($this->attributes($data));

            if ($items !== [] && ! $purchase->inventario_procesado) {
                $purchase->detalles()->delete();
                $this->syncItems($purchase, $items);
            }

            $this->procesarInventario($purchase, $inventario);
        });

        return redirect()
            ->route('compras.index')
            ->with('success', 'Orden de compra actualizada exitosamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Compra $purchase): RedirectResponse
    {
        $this->authorize('delete', $purchase);

        $purchase->delete();

        return redirect()
            ->route('compras.index')
            ->with('success', 'Orden de compra eliminada exitosamente.');
    }

    /**
     * @param  array<int, array{product_id: int, quantity: int, unit_price: float|int|string, received_quantity?: int|string|null}>  $items
     */
    private function syncItems(Compra $compra, array $items): void
    {
        foreach ($items as $item) {
            $producto = Producto::findOrFail($item['product_id']);
            $cantidad = (int) $item['quantity'];
            $precioUnitario = (float) $item['unit_price'];
            $recibida = $item['received_quantity'] ?? ($compra->estado === 'received' ? $cantidad : 0);

            $compra->detalles()->create([
                'producto_id' => $producto->id,
                'cantidad' => $cantidad,
                'precio_unitario' => $precioUnitario,
                'total' => round($cantidad * $precioUnitario, 2),
                'cantidad_recibida' => (int) $recibida,
            ]);
        }

        $compra->calcularTotales();
    }

    private function procesarInventario(Compra $compra, InventarioService $inventario): void
    {
        if ($compra->estado !== 'received' || $compra->inventario_procesado) {
            return;
        }

        $compra->loadMissing('detalles');

        foreach ($compra->detalles as $detalle) {
            $cantidad = (int) ($detalle->cantidad_recibida > 0 ? $detalle->cantidad_recibida : $detalle->cantidad);

            $inventario->entradaCompra($compra, $detalle, $cantidad, (float) $detalle->precio_unitario);
        }

        $compra->update(['inventario_procesado' => true]);
    }

    private function suppliers()
    {
        return Proveedor::where('tienda_id', auth()->user()->tienda_id)
            ->where('activo', true)
            ->select('id', 'nombre')
            ->get()
            ->map(fn (Proveedor $proveedor) => [
                'id' => $proveedor->id,
                'name' => $proveedor->nombre,
            ]);
    }

    private function products()
    {
        return Producto::where('tienda_id', auth()->user()->tienda_id)
            ->where('activo', true)
            ->select('id', 'nombre', 'sku', 'codigo_barras', 'precio', 'costo')
            ->get()
            ->map(fn (Producto $producto) => [
                'id' => $producto->id,
                'name' => $producto->nombre,
                'sku' => $producto->sku,
                'barcode' => $producto->codigo_barras,
                'price' => (float) $producto->precio,
                'cost' => $producto->costo !== null ? (float) $producto->costo : null,
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'proveedor_id' => $data['supplier_id'],
            'numero_orden' => $data['purchase_order_number'],
            'estado' => $data['status'],
            'fecha_orden' => $data['order_date'],
            'fecha_entrega_esperada' => $data['expected_delivery_date'] ?? null,
            'fecha_entrega_real' => $data['actual_delivery_date'] ?? null,
            'notas' => $data['notes'] ?? null,
            'numero_referencia' => $data['reference_number'] ?? null,
        ];
    }
}
