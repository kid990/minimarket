<?php

namespace App\Services\Inventario;

use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleDevolucion;
use App\Models\Devolucion;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventarioService
{
    /**
     * Register the stock entry of a received purchase line.
     */
    public function entradaCompra(Compra $compra, DetalleCompra $detalle, int $cantidad, ?float $costoUnitario = null): void
    {
        if ($cantidad <= 0) {
            return;
        }

        DB::transaction(function () use ($compra, $detalle, $cantidad, $costoUnitario) {
            $producto = Producto::withoutGlobalScopes()->lockForUpdate()->findOrFail($detalle->producto_id);
            $costo = $costoUnitario ?? (float) $detalle->precio_unitario;
            $stockAnterior = (int) $producto->stock;
            $nuevoStock = $stockAnterior + $cantidad;
            $costoAnterior = (float) ($producto->costo ?? 0);
            $nuevoCosto = $nuevoStock > 0
                ? round((($stockAnterior * $costoAnterior) + ($cantidad * $costo)) / $nuevoStock, 2)
                : $costo;

            $producto->forceFill([
                'stock' => $nuevoStock,
                'costo' => $nuevoCosto,
            ])->save();

            $this->crearMovimiento(
                $producto,
                'entrada_compra',
                'entrada',
                $cantidad,
                $costo,
                'compra',
                $compra->id,
                'Recepción de compra',
            );
        });
    }

    public function entradaDevolucion(Devolucion $devolucion, DetalleDevolucion $detalle): void
    {
        $this->ajustar(
            (int) $detalle->producto_id,
            (int) $detalle->cantidad,
            'entrada_devolucion',
            'entrada',
            null,
            'devolucion',
            $devolucion->id,
            'Devolución de cliente',
        );
    }

    public function entradaManual(Producto $producto, int $cantidad, string $motivo, ?string $notas = null): void
    {
        $this->ajustar($producto->id, $cantidad, 'entrada_manual', 'entrada', null, 'ajuste', null, $motivo, $notas);
    }

    public function salidaManual(Producto $producto, int $cantidad, string $motivo, ?string $notas = null): void
    {
        $this->ajustar($producto->id, -$cantidad, 'salida_manual', 'salida', null, 'ajuste', null, $motivo, $notas);
    }

    public function salidaVenta(Venta $venta): void
    {
        $venta->loadMissing('detalles');

        foreach ($venta->detalles as $detalle) {
            $this->ajustar(
                (int) $detalle->producto_id,
                -(int) $detalle->cantidad,
                'salida_venta',
                'salida',
                (float) $detalle->precio_unitario,
                'venta',
                $venta->id,
                'Venta',
            );
        }
    }

    public function tieneSalidaVenta(Venta $venta): bool
    {
        return MovimientoInventario::query()
            ->withoutGlobalScopes()
            ->where('referencia_tipo', 'venta')
            ->where('referencia_id', $venta->id)
            ->where('tipo', 'salida_venta')
            ->exists();
    }

    public function entradaAnulacion(Venta $venta): void
    {
        $venta->loadMissing('detalles');

        foreach ($venta->detalles as $detalle) {
            $this->ajustar(
                (int) $detalle->producto_id,
                (int) $detalle->cantidad,
                'entrada_anulacion',
                'entrada',
                (float) $detalle->precio_unitario,
                'venta',
                $venta->id,
                'Anulación de venta',
            );
        }
    }

    private function ajustar(
        int $productoId,
        int $cantidad,
        string $tipo,
        string $direccion,
        ?float $costoUnitario,
        ?string $referenciaTipo,
        ?int $referenciaId,
        ?string $motivo,
        ?string $notas = null,
    ): void {
        DB::transaction(function () use ($productoId, $cantidad, $tipo, $direccion, $costoUnitario, $referenciaTipo, $referenciaId, $motivo, $notas) {
            $producto = Producto::withoutGlobalScopes()->lockForUpdate()->findOrFail($productoId);
            $nuevoStock = (int) $producto->stock + $cantidad;

            if ($nuevoStock < 0) {
                throw ValidationException::withMessages([
                    'stock' => "Stock insuficiente de {$producto->nombre}.",
                ]);
            }

            $producto->forceFill(['stock' => $nuevoStock])->save();

            $this->crearMovimiento(
                $producto,
                $tipo,
                $direccion,
                abs($cantidad),
                $costoUnitario,
                $referenciaTipo,
                $referenciaId,
                $motivo,
                $notas,
            );
        });
    }

    private function crearMovimiento(
        Producto $producto,
        string $tipo,
        string $direccion,
        int $cantidad,
        ?float $costoUnitario,
        ?string $referenciaTipo,
        ?int $referenciaId,
        ?string $motivo,
        ?string $notas = null,
    ): void {
        MovimientoInventario::create([
            'tienda_id' => $producto->tienda_id,
            'producto_id' => $producto->id,
            'tipo' => $tipo,
            'direccion' => $direccion,
            'cantidad' => $cantidad,
            'costo_unitario' => $costoUnitario,
            'referencia_tipo' => $referenciaTipo,
            'referencia_id' => $referenciaId,
            'motivo' => $motivo,
            'notas' => $notas,
            'user_id' => auth()->id(),
        ]);
    }
}
