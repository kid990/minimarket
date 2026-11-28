<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Display the sales report for the selected period.
     */
    public function index(Request $request): Response
    {
        $data = $this->gather($request);

        return Inertia::render('Reports/Index', $data);
    }

    /**
     * Export the sales of the period as CSV (Excel friendly).
     */
    public function export(Request $request): StreamedResponse
    {
        $data = $this->gather($request);
        $filename = 'reporte_'.str_replace('-', '', $data['from']).'_'.str_replace('-', '', $data['to']).'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $put = fn (array $row) => fputcsv($out, $row, ';');

            $put(['REPORTE DE VENTAS']);
            $put([
                'Periodo',
                Carbon::parse($data['from'])->format('d/m/Y'),
                'al',
                Carbon::parse($data['to'])->format('d/m/Y'),
            ]);
            $put([]);
            $put(['Total ventas', number_format($data['kpis']['total_sales'], 2)]);
            $put(['N° de ventas', $data['kpis']['sales_count']]);
            $put(['Ticket promedio', number_format($data['kpis']['average_ticket'], 2)]);
            $put(['Impuestos', number_format($data['kpis']['total_tax'], 2)]);
            $put([]);

            $put(['VENTAS DEL PERIODO']);
            $put(['Comprobante', 'Fecha', 'Cliente', 'Estado', 'Subtotal', 'Impuesto', 'Total', 'Pagado']);
            foreach ($data['sales'] as $sale) {
                $put([
                    $sale['invoice_number'],
                    $sale['invoice_date'],
                    $sale['customer'],
                    $sale['status'],
                    number_format($sale['subtotal'], 2),
                    number_format($sale['tax'], 2),
                    number_format($sale['total'], 2),
                    number_format($sale['amount_paid'], 2),
                ]);
            }
            $put([]);

            $put(['PRODUCTOS MÁS VENDIDOS']);
            $put(['Producto', 'Cantidad', 'Importe']);
            foreach ($data['topProducts'] as $product) {
                $put([$product['name'], $product['quantity'], number_format($product['total'], 2)]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Gather the report data for the given period.
     *
     * @return array<string, mixed>
     */
    private function gather(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'from.date' => 'La fecha inicial no es válida.',
            'to.date' => 'La fecha final no es válida.',
            'to.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
        ]);

        $from = isset($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : now()->startOfMonth();
        $to = isset($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : now()->endOfDay();

        $tiendaId = auth()->user()->tienda_id;

        $salesQuery = Venta::query()
            ->whereBetween('fecha_emision', [$from->toDateString(), $to->toDateString()])
            ->where('estado', '!=', 'cancelled');

        $totalSales = (float) (clone $salesQuery)->sum('total');
        $totalTax = (float) (clone $salesQuery)->sum('igv');
        $salesCount = (clone $salesQuery)->count();

        $daily = (clone $salesQuery)
            ->selectRaw('DATE(fecha_emision) as day, SUM(total) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $series = [];
        $cursor = $from->copy()->startOfDay();
        $last = $to->copy()->startOfDay();
        while ($cursor->lessThanOrEqualTo($last)) {
            $key = $cursor->toDateString();
            $series[] = [
                'date' => $key,
                'total' => (float) ($daily[$key] ?? 0),
            ];
            $cursor = $cursor->addDay();
        }

        $topProducts = DB::table('detalle_ventas')
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->join('productos', 'productos.id', '=', 'detalle_ventas.producto_id')
            ->where('ventas.tienda_id', $tiendaId)
            ->whereNull('ventas.deleted_at')
            ->where('ventas.estado', '!=', 'cancelled')
            ->whereBetween('ventas.fecha_emision', [$from->toDateString(), $to->toDateString()])
            ->select(
                'productos.nombre as name',
                DB::raw('SUM(detalle_ventas.cantidad) as quantity'),
                DB::raw('SUM(detalle_ventas.total) as total')
            )
            ->groupBy('productos.id', 'productos.nombre')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'quantity' => (int) $row->quantity,
                'total' => (float) $row->total,
            ]);

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'kpis' => [
                'total_sales' => $totalSales,
                'sales_count' => $salesCount,
                'average_ticket' => $salesCount > 0 ? round($totalSales / $salesCount, 2) : 0,
                'total_tax' => $totalTax,
                'low_stock_count' => Producto::whereColumn('stock', '<=', 'stock_minimo')->count(),
            ],
            'series' => $series,
            'topProducts' => $topProducts,
            'paymentMethods' => (clone $salesQuery)
                ->select(
                    'metodo_pago',
                    DB::raw('SUM(total) as total'),
                    DB::raw('COUNT(*) as count'),
                )
                ->groupBy('metodo_pago')
                ->get()
                ->map(fn ($row) => [
                    'method' => $row->metodo_pago,
                    'total' => (float) $row->total,
                    'count' => (int) $row->count,
                ]),
            'sales' => (clone $salesQuery)
                ->with('cliente')
                ->latest('fecha_emision')
                ->limit(200)
                ->get()
                ->map(fn (Venta $venta) => [
                    'id' => $venta->id,
                    'invoice_number' => $venta->numero_comprobante,
                    'invoice_date' => $venta->fecha_emision->format('Y-m-d'),
                    'customer' => $venta->cliente->nombre,
                    'status' => $venta->estado,
                    'subtotal' => (float) $venta->subtotal,
                    'tax' => (float) $venta->igv,
                    'total' => (float) $venta->total,
                    'amount_paid' => (float) $venta->monto_pagado,
                ]),
        ];
    }
}
