<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the dashboard: platform summary for the superadmin, store KPIs otherwise.
     */
    public function index(): Response
    {
        if (auth()->user()->isSuperAdmin()) {
            return $this->platformDashboard();
        }

        $tiendaId = auth()->user()->tienda_id;

        $todaySales = Venta::query()
            ->whereDate('fecha_emision', today())
            ->where('estado', '!=', 'cancelled');

        $monthSales = Venta::query()
            ->whereMonth('fecha_emision', today()->month)
            ->whereYear('fecha_emision', today()->year)
            ->where('estado', '!=', 'cancelled');

        $topProducts = DB::table('detalle_ventas')
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->join('productos', 'productos.id', '=', 'detalle_ventas.producto_id')
            ->where('ventas.tienda_id', $tiendaId)
            ->whereNull('ventas.deleted_at')
            ->where('ventas.estado', '!=', 'cancelled')
            ->whereMonth('ventas.fecha_emision', today()->month)
            ->whereYear('ventas.fecha_emision', today()->year)
            ->select(
                'productos.nombre as name',
                DB::raw('SUM(detalle_ventas.cantidad) as quantity'),
                DB::raw('SUM(detalle_ventas.total) as total')
            )
            ->groupBy('productos.id', 'productos.nombre')
            ->orderByDesc('quantity')
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => [
                'today_total' => (float) (clone $todaySales)->sum('total'),
                'today_count' => (clone $todaySales)->count(),
                'month_total' => (float) (clone $monthSales)->sum('total'),
                'month_count' => (clone $monthSales)->count(),
                'products_count' => Producto::count(),
                'low_stock_count' => Producto::whereColumn('stock', '<=', 'stock_minimo')->count(),
                'pending_count' => Venta::whereIn('estado', ['draft', 'pending'])->count(),
                'customers_count' => Cliente::where('es_generico', false)->count(),
            ],
            'recentSales' => Venta::query()
                ->with('cliente')
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (Venta $venta) => [
                    'id' => $venta->id,
                    'invoice_number' => $venta->numero_comprobante,
                    'customer' => $venta->cliente->nombre,
                    'status' => $venta->estado,
                    'invoice_date' => $venta->fecha_emision->format('Y-m-d'),
                    'total' => (float) $venta->total,
                ]),
            'lowStockProducts' => Producto::query()
                ->whereColumn('stock', '<=', 'stock_minimo')
                ->orderBy('stock')
                ->limit(5)
                ->get()
                ->map(fn (Producto $producto) => [
                    'id' => $producto->id,
                    'name' => $producto->nombre,
                    'stock' => $producto->stock,
                    'min_stock' => $producto->stock_minimo,
                ]),
            'topProducts' => $topProducts,
        ]);
    }

    /**
     * Build the platform-wide summary shown to the superadmin.
     */
    private function platformDashboard(): Response
    {
        $monthSales = Venta::query()
            ->whereMonth('fecha_emision', today()->month)
            ->whereYear('fecha_emision', today()->year)
            ->where('estado', '!=', 'cancelled');

        return Inertia::render('Dashboard', [
            'platform' => [
                'stores_total' => Tienda::count(),
                'stores_active' => Tienda::where('activo', true)->count(),
                'users_total' => User::whereNotNull('tienda_id')->count(),
                'cashiers_total' => User::where('rol', User::ROLE_CASHIER)->count(),
                'cashier_limit_total' => (int) Tienda::sum('max_cajeros'),
                'month_total' => (float) (clone $monthSales)->sum('total'),
                'month_count' => (clone $monthSales)->count(),
                'stores' => Tienda::query()
                    ->withCount(['cajeros', 'usuarios'])
                    ->orderBy('nombre')
                    ->limit(5)
                    ->get()
                    ->map(fn (Tienda $tienda) => [
                        'id' => $tienda->id,
                        'name' => $tienda->nombre,
                        'is_active' => $tienda->activo,
                        'max_cashiers' => $tienda->max_cajeros,
                        'cashiers_count' => $tienda->cajeros_count,
                        'users_count' => $tienda->usuarios_count,
                    ]),
            ],
        ]);
    }
}
