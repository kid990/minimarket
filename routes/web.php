<?php

use App\Http\Controllers\CajaController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Plataforma (solo superadmin)
    Route::middleware('can:manage-platform')->group(function () {
        Route::resource('tiendas', StoreController::class)
            ->parameters(['tiendas' => 'store'])
            ->except('show');
    });

    // Operación de la tienda (requiere tenant)
    Route::middleware('tenant')->group(function () {
        // Punto de venta
        Route::get('punto-de-venta', [PosController::class, 'index'])->name('punto-venta.index');
        Route::post('punto-de-venta/checkout', [PosController::class, 'checkout'])->name('punto-venta.checkout');
        Route::post('documento/consultar', [DocumentoController::class, 'consultar'])
            ->middleware('throttle:20,1')
            ->name('documento.consultar');

        // Caja
        Route::get('caja', [CajaController::class, 'index'])->name('caja.index');
        Route::post('caja/abrir', [CajaController::class, 'abrir'])->name('caja.abrir');
        Route::post('caja/cerrar', [CajaController::class, 'cerrar'])->name('caja.cerrar');

        // Clientes (solo administradores, listado generado por las ventas)
        Route::middleware('can:view-customers')->group(function () {
            Route::get('clientes', [CustomerController::class, 'index'])->name('clientes.index');
        });

        // Ventas
        Route::redirect('ventas/create', 'punto-de-venta')->name('ventas.create');
        Route::post('ventas/{sale}/emit', [SaleController::class, 'emit'])->name('ventas.emit');
        Route::resource('ventas', SaleController::class)
            ->except(['create'])
            ->parameters(['ventas' => 'sale']);

        // Devoluciones
        Route::get('devoluciones', [ReturnController::class, 'index'])->name('devoluciones.index');
        Route::get('devoluciones/create', [ReturnController::class, 'create'])->name('devoluciones.create');
        Route::post('devoluciones', [ReturnController::class, 'store'])->name('devoluciones.store');

        // Catálogo e inventario (solo administradores)
        Route::middleware('can:manage-catalog')->group(function () {
            Route::resource('categorias', CategoryController::class)
                ->parameters(['categorias' => 'category']);
            Route::resource('proveedores', SupplierController::class)
                ->parameters(['proveedores' => 'supplier']);
            Route::resource('productos', ProductController::class)
                ->parameters(['productos' => 'product']);
            Route::resource('compras', PurchaseController::class)
                ->parameters(['compras' => 'purchase']);

            // Inventario
            Route::get('inventario', [InventarioController::class, 'index'])->name('inventario.index');
            Route::post('inventario/entrada', [InventarioController::class, 'entrada'])->name('inventario.entrada');
            Route::post('inventario/salida', [InventarioController::class, 'salida'])->name('inventario.salida');
        });

        // Usuarios (solo administradores)
        Route::middleware('can:manage-users')->group(function () {
            Route::resource('usuarios', UserController::class)
                ->parameters(['usuarios' => 'user'])
                ->except('show');
        });

        // Reportes (solo administradores)
        Route::middleware('can:view-reports')->group(function () {
            Route::get('reportes', [ReportController::class, 'index'])->name('reportes.index');
            Route::get('reportes/export', [ReportController::class, 'export'])->name('reportes.export');
        });
    });
});

require __DIR__.'/settings.php';
