<?php

namespace App\Services\Caja;

use App\Models\Devolucion;
use App\Models\SesionCaja;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CajaService
{
    /**
     * Get the open cash session of a cashier in the store.
     */
    public function sesionAbierta(int $tiendaId, int $userId): ?SesionCaja
    {
        return SesionCaja::query()
            ->where('tienda_id', $tiendaId)
            ->where('abierta_por_id', $userId)
            ->where('estado', 'abierta')
            ->latest('abierta_en')
            ->first();
    }

    /**
     * Get all open cash sessions of the store.
     *
     * @return Collection<int, SesionCaja>
     */
    public function sesionesAbiertas(int $tiendaId): Collection
    {
        return SesionCaja::query()
            ->with('abiertaPor:id,name')
            ->where('tienda_id', $tiendaId)
            ->where('estado', 'abierta')
            ->orderBy('abierta_en')
            ->get();
    }

    public function abrir(int $tiendaId, int $userId, float $montoInicial, ?string $notas = null): SesionCaja
    {
        if ($this->sesionAbierta($tiendaId, $userId)) {
            throw ValidationException::withMessages([
                'caja' => 'Ya tienes una caja abierta. Ciérrala antes de abrir otra.',
            ]);
        }

        return SesionCaja::create([
            'tienda_id' => $tiendaId,
            'abierta_por_id' => $userId,
            'estado' => 'abierta',
            'monto_inicial' => $montoInicial,
            'abierta_en' => now(),
            'notas' => $notas,
        ]);
    }

    /**
     * @return array{
     *   total_ventas: float,
     *   cantidad_ventas: int,
     *   por_metodo: array<string, array{total: float, cantidad: int}>,
     *   total_efectivo: float,
     *   devoluciones_efectivo: float,
     *   esperado_efectivo: float
     * }
     */
    public function resumen(SesionCaja $sesion): array
    {
        $ventas = Venta::query()
            ->where('sesion_caja_id', $sesion->id)
            ->where('estado', '!=', 'cancelled');

        $totalVentas = (float) (clone $ventas)->sum('total');
        $cantidadVentas = (clone $ventas)->count();

        $porMetodo = [];
        foreach (Venta::METODOS_PAGO as $metodo) {
            $porMetodo[$metodo] = [
                'total' => (float) (clone $ventas)->where('metodo_pago', $metodo)->sum('total'),
                'cantidad' => (clone $ventas)->where('metodo_pago', $metodo)->count(),
            ];
        }

        $totalEfectivo = $porMetodo['efectivo']['total'] ?? 0.0;

        $devolucionesEfectivo = (float) Devolucion::query()
            ->where('metodo_reembolso', 'efectivo')
            ->where(function ($query) use ($sesion) {
                $query->where('sesion_caja_id', $sesion->id)
                    ->orWhere(function ($query) use ($sesion) {
                        $query->whereNull('sesion_caja_id')
                            ->whereHas('venta', fn ($venta) => $venta->where('sesion_caja_id', $sesion->id));
                    });
            })
            ->sum('total');

        $esperado = round((float) $sesion->monto_inicial + $totalEfectivo - $devolucionesEfectivo, 2);

        return [
            'total_ventas' => $totalVentas,
            'cantidad_ventas' => $cantidadVentas,
            'por_metodo' => $porMetodo,
            'total_efectivo' => $totalEfectivo,
            'devoluciones_efectivo' => $devolucionesEfectivo,
            'esperado_efectivo' => $esperado,
        ];
    }

    public function cerrar(SesionCaja $sesion, float $montoContado, int $userId, ?string $notas = null): SesionCaja
    {
        if (! $sesion->estaAbierta()) {
            throw ValidationException::withMessages([
                'caja' => 'La caja ya está cerrada.',
            ]);
        }

        $resumen = $this->resumen($sesion);
        $esperado = $resumen['esperado_efectivo'];
        $diferencia = round($montoContado - $esperado, 2);

        return DB::transaction(function () use ($sesion, $montoContado, $esperado, $diferencia, $userId, $notas) {
            $sesion->update([
                'estado' => 'cerrada',
                'cerrada_por_id' => $userId,
                'monto_esperado_efectivo' => $esperado,
                'monto_contado' => $montoContado,
                'diferencia' => $diferencia,
                'cerrada_en' => now(),
                'notas' => $notas ?? $sesion->notas,
            ]);

            return $sesion->refresh();
        });
    }
}
