<?php

namespace App\Http\Controllers;

use App\Models\SesionCaja;
use App\Services\Caja\CajaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CajaController extends Controller
{
    public function index(CajaService $caja): Response
    {
        $user = auth()->user();
        abort_if($user->isSuperAdmin(), 403);

        $tiendaId = $user->tienda_id;

        if ($user->isAdmin()) {
            $abiertas = $caja->sesionesAbiertas($tiendaId)
                ->map(function (SesionCaja $abierta) use ($caja) {
                    $resumen = $caja->resumen($abierta);

                    return [
                        'id' => $abierta->id,
                        'cajero' => $abierta->abiertaPor?->name ?? 'Sin usuario',
                        'monto_inicial' => (float) $abierta->monto_inicial,
                        'abierta_en' => $abierta->abierta_en?->toDateTimeString(),
                        'total_ventas' => $resumen['total_ventas'],
                        'cantidad_ventas' => $resumen['cantidad_ventas'],
                        'esperado_efectivo' => $resumen['esperado_efectivo'],
                    ];
                })
                ->values();

            $historial = SesionCaja::query()
                ->with('abiertaPor:id,name')
                ->where('tienda_id', $tiendaId)
                ->where('estado', 'cerrada')
                ->latest('cerrada_en')
                ->limit(10)
                ->get()
                ->map(fn (SesionCaja $cerrada) => [
                    'id' => $cerrada->id,
                    'cajero' => $cerrada->abiertaPor?->name ?? 'Sin usuario',
                    'monto_inicial' => (float) $cerrada->monto_inicial,
                    'monto_esperado_efectivo' => (float) $cerrada->monto_esperado_efectivo,
                    'monto_contado' => (float) $cerrada->monto_contado,
                    'diferencia' => (float) $cerrada->diferencia,
                    'abierta_en' => $cerrada->abierta_en?->toDateTimeString(),
                    'cerrada_en' => $cerrada->cerrada_en?->toDateTimeString(),
                ]);

            return Inertia::render('Caja/Admin', [
                'abiertas' => $abiertas,
                'historial' => $historial,
            ]);
        }

        $sesion = $caja->sesionAbierta($tiendaId, $user->id);

        return Inertia::render('Caja/Index', [
            'sesion' => $sesion ? [
                'id' => $sesion->id,
                'monto_inicial' => (float) $sesion->monto_inicial,
                'abierta_en' => $sesion->abierta_en?->toDateTimeString(),
            ] : null,
            'resumen' => $sesion ? $caja->resumen($sesion) : null,
            'historial' => SesionCaja::query()
                ->with('abiertaPor:id,name')
                ->where('tienda_id', $tiendaId)
                ->where('abierta_por_id', $user->id)
                ->where('estado', 'cerrada')
                ->latest('cerrada_en')
                ->limit(10)
                ->get()
                ->map(fn (SesionCaja $cerrada) => [
                    'id' => $cerrada->id,
                    'cajero' => $cerrada->abiertaPor?->name ?? 'Sin usuario',
                    'monto_inicial' => (float) $cerrada->monto_inicial,
                    'monto_esperado_efectivo' => (float) $cerrada->monto_esperado_efectivo,
                    'monto_contado' => (float) $cerrada->monto_contado,
                    'diferencia' => (float) $cerrada->diferencia,
                    'abierta_en' => $cerrada->abierta_en?->toDateTimeString(),
                    'cerrada_en' => $cerrada->cerrada_en?->toDateTimeString(),
                ]),
        ]);
    }

    public function abrir(Request $request, CajaService $caja): RedirectResponse
    {
        $user = auth()->user();
        abort_if($user->isSuperAdmin(), 403);

        if ($user->isAdmin()) {
            return redirect()
                ->route('caja.index')
                ->with('error', 'Solo los cajeros pueden abrir caja.');
        }

        $data = $request->validate([
            'monto_inicial' => ['required', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ]);

        $caja->abrir(
            $user->tienda_id,
            $user->id,
            (float) $data['monto_inicial'],
            $data['notas'] ?? null,
        );

        return redirect()
            ->route('caja.index')
            ->with('success', 'Caja abierta correctamente.');
    }

    public function cerrar(Request $request, CajaService $caja): RedirectResponse
    {
        abort_if(auth()->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'monto_contado' => ['required', 'numeric', 'min:0'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ]);

        $sesion = $caja->sesionAbierta(auth()->user()->tienda_id, auth()->id());

        if (! $sesion) {
            return redirect()
                ->route('caja.index')
                ->with('error', 'No tienes una caja abierta.');
        }

        $cerrada = $caja->cerrar(
            $sesion,
            (float) $data['monto_contado'],
            auth()->id(),
            $data['notas'] ?? null,
        );

        $mensaje = $cerrada->diferencia == 0
            ? 'Caja cerrada sin diferencias.'
            : 'Caja cerrada. Diferencia: S/ '.number_format((float) $cerrada->diferencia, 2);

        return redirect()
            ->route('caja.index')
            ->with('success', $mensaje);
    }
}
