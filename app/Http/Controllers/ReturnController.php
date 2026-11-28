<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleReturnRequest;
use App\Models\Devolucion;
use App\Models\Venta;
use App\Services\Caja\CajaService;
use App\Services\Inventario\InventarioService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReturnController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the returns.
     */
    public function index(): Response
    {
        $this->authorize('viewAny', Devolucion::class);

        return Inertia::render('Returns/Index', [
            'returns' => Devolucion::query()
                ->with('venta')
                ->withCount('detalles')
                ->where('tienda_id', auth()->user()->tienda_id)
                ->latest()
                ->paginate(15)
                ->through(fn (Devolucion $devolucion) => [
                    'id' => $devolucion->id,
                    'sale_id' => $devolucion->venta_id,
                    'return_number' => $devolucion->numero_devolucion,
                    'invoice_number' => $devolucion->venta->numero_comprobante,
                    'return_date' => $devolucion->fecha_devolucion->format('Y-m-d'),
                    'items_count' => $devolucion->detalles_count,
                    'total' => (float) $devolucion->total,
                    'reason' => $devolucion->motivo,
                    'refund_method' => $devolucion->metodo_reembolso,
                    'restock' => $devolucion->reingresa_stock,
                ]),
        ]);
    }

    /**
     * Show the form for creating a new return.
     */
    public function create(): Response
    {
        $this->authorize('create', Devolucion::class);

        $ventas = Venta::query()
            ->with(['cliente', 'detalles.producto'])
            ->where('tienda_id', auth()->user()->tienda_id)
            ->where('estado', 'paid')
            ->latest()
            ->limit(100)
            ->get();

        $devueltas = $this->returnedQuantities($ventas->pluck('id')->all());

        return Inertia::render('Returns/Create', [
            'sales' => $ventas->map(fn (Venta $venta) => [
                'id' => $venta->id,
                'invoice_number' => $venta->numero_comprobante,
                'invoice_date' => $venta->fecha_emision->format('Y-m-d'),
                'customer' => $venta->cliente->nombre,
                'payment_method' => $venta->metodo_pago,
                'payment_method_label' => $venta->metodo_pago_label,
                'total' => (float) $venta->total,
                'items' => $venta->detalles
                    ->map(function ($item) use ($venta, $devueltas) {
                        $devuelto = (int) ($devueltas["{$venta->id}:{$item->producto_id}"] ?? 0);

                        return [
                            'product_id' => $item->producto_id,
                            'product_name' => $item->producto->nombre,
                            'quantity' => $item->cantidad,
                            'returned_quantity' => $devuelto,
                            'available_quantity' => max(0, $item->cantidad - $devuelto),
                            'unit_price' => (float) $item->precio_unitario,
                        ];
                    })
                    ->filter(fn ($item) => $item['available_quantity'] > 0)
                    ->values(),
            ])
                ->filter(fn ($venta) => count($venta['items']) > 0)
                ->values(),
        ]);
    }

    /**
     * Store a newly created return.
     */
    public function store(
        SaleReturnRequest $request,
        InventarioService $inventario,
        CajaService $caja,
    ): RedirectResponse {
        $this->authorize('create', Devolucion::class);

        $data = $request->validated();
        $tiendaId = auth()->user()->tienda_id;

        /** @var Venta $venta */
        $venta = Venta::with('detalles.producto')->findOrFail($data['sale_id']);

        if (Carbon::parse($data['return_date'])->lt($venta->fecha_emision)) {
            throw ValidationException::withMessages([
                'return_date' => 'La fecha de devolución no puede ser anterior a la fecha de la venta.',
            ]);
        }

        $metodoReembolso = $data['metodo_reembolso'] ?? null;
        $sesion = $caja->sesionAbierta($tiendaId, auth()->id());

        if ($metodoReembolso === 'efectivo' && ! $sesion) {
            throw ValidationException::withMessages([
                'metodo_reembolso' => 'Abre tu caja para registrar un reembolso en efectivo.',
            ]);
        }

        $items = collect($data['items'])
            ->filter(fn ($item) => (int) $item['quantity'] > 0)
            ->values();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Debes seleccionar al menos un producto a devolver.',
            ]);
        }

        $devueltas = $this->returnedQuantities([$venta->id]);

        foreach ($items as $index => $item) {
            $detalle = $venta->detalles->firstWhere('producto_id', $item['product_id']);

            if (! $detalle) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'El producto no pertenece a esta venta.',
                ]);
            }

            $disponible = (int) $detalle->cantidad - (int) ($devueltas["{$venta->id}:{$item['product_id']}"] ?? 0);

            if ((int) $item['quantity'] > $disponible) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => "Solo puedes devolver hasta {$disponible} unidades de {$detalle->producto->nombre}.",
                ]);
            }
        }

        DB::transaction(function () use ($venta, $items, $data, $tiendaId, $inventario, $sesion, $metodoReembolso) {
            $reingresaStock = (bool) ($data['reingresa_stock'] ?? true);

            $devolucion = Devolucion::create([
                'tienda_id' => $tiendaId,
                'venta_id' => $venta->id,
                'sesion_caja_id' => $sesion?->id,
                'numero_devolucion' => $this->nextReturnNumber($tiendaId),
                'fecha_devolucion' => $data['return_date'],
                'motivo' => $data['reason'] ?? null,
                'metodo_reembolso' => $metodoReembolso,
                'reingresa_stock' => $reingresaStock,
                'notas' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $detalle = $venta->detalles->firstWhere('producto_id', $item['product_id']);
                $cantidad = (int) $item['quantity'];
                $precioUnitario = (float) $detalle->precio_unitario;

                $detalleDevolucion = $devolucion->detalles()->create([
                    'producto_id' => $detalle->producto_id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precioUnitario,
                    'total' => round($cantidad * $precioUnitario, 2),
                ]);

                if ($reingresaStock) {
                    $inventario->entradaDevolucion($devolucion, $detalleDevolucion);
                }
            }

            $devolucion->calcularTotal();
        });

        return redirect()
            ->route('devoluciones.index')
            ->with('success', 'Devolución registrada exitosamente.');
    }

    /**
     * Total returned quantity per "sale:product" key.
     *
     * @param  array<int, int>  $ventaIds
     * @return Collection<string, int>
     */
    private function returnedQuantities(array $ventaIds)
    {
        return DB::table('detalle_devoluciones')
            ->join('devoluciones', 'devoluciones.id', '=', 'detalle_devoluciones.devolucion_id')
            ->whereIn('devoluciones.venta_id', $ventaIds)
            ->whereNull('devoluciones.deleted_at')
            ->select(
                'devoluciones.venta_id',
                'detalle_devoluciones.producto_id',
                DB::raw('SUM(detalle_devoluciones.cantidad) as quantity')
            )
            ->groupBy('devoluciones.venta_id', 'detalle_devoluciones.producto_id')
            ->get()
            ->mapWithKeys(fn ($row) => [
                "{$row->venta_id}:{$row->producto_id}" => (int) $row->quantity,
            ]);
    }

    /**
     * Generate the next return number for the store.
     */
    private function nextReturnNumber(int $tiendaId): string
    {
        $prefix = 'DEV-'.now()->format('Ymd');
        $sequence = Devolucion::where('tienda_id', $tiendaId)
            ->where('numero_devolucion', 'like', "{$prefix}-%")
            ->count() + 1;

        do {
            $number = sprintf('%s-%04d', $prefix, $sequence++);
        } while (
            Devolucion::where('tienda_id', $tiendaId)
                ->where('numero_devolucion', $number)
                ->exists()
        );

        return $number;
    }
}
