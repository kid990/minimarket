<?php

namespace App\Http\Controllers;

use App\Http\Requests\PosCheckoutRequest;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\Caja\CajaService;
use App\Services\Clientes\ClienteResolver;
use App\Services\Inventario\InventarioService;
use App\Services\Nubefact\NubefactService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the point of sale terminal.
     */
    public function index(CajaService $caja): Response
    {
        $tiendaId = auth()->user()->tienda_id;
        $sesion = $caja->sesionAbierta($tiendaId, auth()->id());

        return Inertia::render('POS/Index', [
            'products' => Producto::query()
                ->where('activo', true)
                ->where('stock', '>', 0)
                ->with('categoria:id,nombre')
                ->select('id', 'nombre', 'sku', 'codigo_barras', 'precio', 'stock', 'categoria_id', 'ruta_imagen', 'ruta_miniatura')
                ->orderBy('nombre')
                ->get()
                ->map(fn (Producto $producto) => [
                    'id' => $producto->id,
                    'name' => $producto->nombre,
                    'sku' => $producto->sku,
                    'barcode' => $producto->codigo_barras,
                    'price' => (float) $producto->precio,
                    'stock' => $producto->stock,
                    'category_id' => $producto->categoria_id,
                    'category' => $producto->categoria ? [
                        'id' => $producto->categoria->id,
                        'name' => $producto->categoria->nombre,
                    ] : null,
                    'image_url' => $producto->image_url,
                    'thumbnail_url' => $producto->thumbnail_url,
                    'is_active' => $producto->activo,
                ]),
            'categories' => Categoria::query()
                ->where('tienda_id', auth()->user()->tienda_id)
                ->orderBy('nombre')
                ->select('id', 'nombre')
                ->get()
                ->map(fn (Categoria $categoria) => [
                    'id' => $categoria->id,
                    'name' => $categoria->nombre,
                ]),
            'igv_percentage' => (float) config('nubefact.igv_percentage', 18),
            'boleta_document_required_from' => (float) config('nubefact.boleta_document_required_from', 700),
            'metodos_pago' => Venta::METODOS_PAGO,
            'sesion_caja' => $sesion ? [
                'id' => $sesion->id,
                'monto_inicial' => (float) $sesion->monto_inicial,
                'abierta_en' => $sesion->abierta_en?->toDateTimeString(),
            ] : null,
        ]);
    }

    /**
     * Register a sale from the POS cart, decreasing stock.
     */
    public function checkout(
        PosCheckoutRequest $request,
        NubefactService $nubefact,
        ClienteResolver $clientes,
        CajaService $caja,
        InventarioService $inventario,
    ): RedirectResponse {
        $this->authorize('create', Venta::class);

        $data = $request->validated();
        $tiendaId = auth()->user()->tienda_id;
        $sesion = $caja->sesionAbierta($tiendaId, auth()->id());

        if (! $sesion) {
            throw ValidationException::withMessages([
                'caja' => 'Abre la caja antes de registrar ventas.',
            ]);
        }

        $tipo = $data['document_type'] ?? 'none';
        $metodoPago = $data['metodo_pago'] ?? 'efectivo';
        $documento = filled($data['customer_document'] ?? null) ? $data['customer_document'] : null;
        $nombre = filled($data['customer_name'] ?? null) ? $data['customer_name'] : null;
        $direccion = filled($data['customer_address'] ?? null) ? $data['customer_address'] : null;

        unset($data['document_type'], $data['customer_document'], $data['customer_name'], $data['customer_address']);

        $venta = DB::transaction(function () use ($data, $tiendaId, $sesion, $tipo, $metodoPago, $documento, $nombre, $direccion, $nubefact, $clientes, $inventario) {
            $cliente = $clientes->resolver($tiendaId, $documento, $nombre, $direccion);

            $attributes = [
                'tienda_id' => $tiendaId,
                'cliente_id' => $cliente->id,
                'numero_comprobante' => $this->nextInvoiceNumber($tiendaId),
                'estado' => 'paid',
                'origen' => 'pos',
                'metodo_pago' => $metodoPago,
                'sesion_caja_id' => $sesion->id,
                'fecha_emision' => now()->toDateString(),
                'fecha_pago' => now()->toDateString(),
                'monto_pagado' => 0,
                'vuelto' => 0,
                'notas' => 'Venta registrada desde el POS',
            ];

            if ($nubefact->supports($tipo)) {
                $attributes = array_merge(
                    $attributes,
                    $nubefact->prepareDocument($tiendaId, $tipo),
                );
            }

            $venta = Venta::create($attributes);

            foreach ($data['items'] as $index => $item) {
                /** @var Producto $producto */
                $producto = Producto::findOrFail($item['product_id']);
                $cantidad = (int) $item['quantity'];

                if ($cantidad > $producto->stock) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Stock insuficiente de {$producto->nombre} (disponible: {$producto->stock}).",
                    ]);
                }

                $precioUnitario = (float) $producto->precio;

                $venta->detalles()->create([
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precioUnitario,
                    'total' => round($cantidad * $precioUnitario, 2),
                ]);
            }

            $venta->calcularTotales();
            $this->assertBoletaDocument($venta, $cliente);

            $total = (float) $venta->total;

            if ($metodoPago === 'efectivo') {
                $recibido = round((float) $data['amount_paid'], 2);

                if ($recibido < $total) {
                    throw ValidationException::withMessages([
                        'amount_paid' => 'El monto recibido no puede ser menor al total.',
                    ]);
                }

                $venta->update([
                    'monto_pagado' => $recibido,
                    'vuelto' => round($recibido - $total, 2),
                ]);
            } else {
                $venta->update([
                    'monto_pagado' => $total,
                    'vuelto' => 0,
                ]);
            }

            $inventario->salidaVenta($venta);

            return $venta;
        });

        if ($venta->tipo_comprobante) {
            $result = $nubefact->emit($venta);

            return redirect()
                ->route('ventas.show', $venta)
                ->with(
                    $result['ok'] ? 'success' : 'error',
                    'Venta registrada. '.$result['message'],
                );
        }

        return redirect()
            ->route('ventas.show', $venta)
            ->with('success', 'Venta registrada exitosamente.');
    }

    /**
     * Generate the next POS invoice number for the store.
     */
    private function nextInvoiceNumber(int $tiendaId): string
    {
        $prefix = 'POS-'.now()->format('Ymd');
        $sequence = Venta::where('tienda_id', $tiendaId)
            ->where('numero_comprobante', 'like', "{$prefix}-%")
            ->count() + 1;

        do {
            $number = sprintf('%s-%04d', $prefix, $sequence++);
        } while (
            Venta::where('tienda_id', $tiendaId)
                ->where('numero_comprobante', $number)
                ->exists()
        );

        return $number;
    }

    /**
     * Boletas above the configured threshold require a document.
     */
    private function assertBoletaDocument(Venta $venta, Cliente $cliente): void
    {
        $umbral = (float) config('nubefact.boleta_document_required_from', 700);

        if (
            $umbral > 0
            && $venta->tipo_comprobante === 'boleta'
            && (float) $venta->total >= $umbral
            && $cliente->es_generico
        ) {
            throw ValidationException::withMessages([
                'customer_document' => 'Para boletas desde S/ '.number_format($umbral, 2).' debes ingresar DNI o RUC.',
            ]);
        }
    }
}
