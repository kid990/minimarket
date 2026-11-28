<?php

namespace App\Http\Controllers;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\Inventario\InventarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventarioController extends Controller
{
    public function index(Request $request): Response
    {
        $tiendaId = auth()->user()->tienda_id;
        $productoId = $request->filled('producto_id') ? (int) $request->input('producto_id') : null;

        $movimientos = MovimientoInventario::query()
            ->with(['producto:id,nombre,sku', 'user:id,name'])
            ->where('tienda_id', $tiendaId)
            ->when($productoId, fn ($query) => $query->where('producto_id', $productoId))
            ->latest()
            ->paginate(20)
            ->through(fn (MovimientoInventario $movimiento) => [
                'id' => $movimiento->id,
                'producto' => [
                    'id' => $movimiento->producto?->id,
                    'name' => $movimiento->producto?->nombre,
                    'sku' => $movimiento->producto?->sku,
                ],
                'tipo' => $movimiento->tipo,
                'direccion' => $movimiento->direccion,
                'cantidad' => $movimiento->cantidad,
                'costo_unitario' => (float) $movimiento->costo_unitario,
                'motivo' => $movimiento->motivo,
                'notas' => $movimiento->notas,
                'usuario' => $movimiento->user?->name,
                'created_at' => $movimiento->created_at?->toDateTimeString(),
            ]);

        return Inertia::render('Inventario/Index', [
            'movimientos' => $movimientos,
            'producto_id' => $productoId,
            'products' => Producto::where('tienda_id', $tiendaId)
                ->where('activo', true)
                ->select('id', 'nombre', 'sku', 'codigo_barras', 'stock')
                ->orderBy('nombre')
                ->get()
                ->map(fn (Producto $producto) => [
                    'id' => $producto->id,
                    'name' => $producto->nombre,
                    'sku' => $producto->sku,
                    'barcode' => $producto->codigo_barras,
                    'stock' => $producto->stock,
                ]),
        ]);
    }

    public function entrada(Request $request, InventarioService $inventario): RedirectResponse
    {
        $data = $this->validateMovimiento($request);
        $producto = Producto::findOrFail($data['producto_id']);

        $inventario->entradaManual(
            $producto,
            (int) $data['cantidad'],
            $data['motivo'],
            $data['notas'] ?? null,
        );

        return back()->with('success', 'Entrada de inventario registrada.');
    }

    public function salida(Request $request, InventarioService $inventario): RedirectResponse
    {
        $data = $this->validateMovimiento($request);
        $producto = Producto::findOrFail($data['producto_id']);

        $inventario->salidaManual(
            $producto,
            (int) $data['cantidad'],
            $data['motivo'],
            $data['notas'] ?? null,
        );

        return back()->with('success', 'Salida de inventario registrada.');
    }

    /**
     * @return array{producto_id: int, cantidad: int, motivo: string, notas?: ?string}
     */
    private function validateMovimiento(Request $request): array
    {
        return $request->validate([
            'producto_id' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')->where('tienda_id', auth()->user()->tienda_id),
            ],
            'cantidad' => ['required', 'integer', 'min:1'],
            'motivo' => ['required', 'string', 'max:255'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
