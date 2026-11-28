<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleVenta;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use App\Services\Clientes\ClienteResolver;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Platform superadmin (login: superadmin@minimarket.test / password)
        $this->seedUser('superadmin@minimarket.test', 'Super Administrador', User::ROLE_SUPERADMIN, null);

        $tienda = Tienda::firstOrCreate(
            ['email' => 'demo.store@example.com'],
            [
                'nombre' => 'Minimarket San José',
                'telefono' => '+51 1 555 0101',
                'direccion' => 'Av. Los Olivos 123, San Martín de Porres, Lima',
                'max_cajeros' => 5,
            ],
        );

        $this->seedUsers($tienda, [
            'demo@example.com' => ['Demo User', User::ROLE_ADMIN],
            'admin@minimarket.test' => ['Administrador del Sistema', User::ROLE_ADMIN],
            'cajero@minimarket.test' => ['Carlos Cajero', User::ROLE_CASHIER],
        ]);

        $this->seedStoreData($tienda);

        $tienda2 = Tienda::firstOrCreate(
            ['email' => 'another.store@example.com'],
            [
                'nombre' => 'Bodega Central',
                'telefono' => '+51 1 555 0202',
                'direccion' => 'Jr. Puno 456, Cercado de Lima',
                'max_cajeros' => 3,
            ],
        );

        $this->seedUsers($tienda2, [
            'another@example.com' => ['Another User', User::ROLE_ADMIN],
        ]);

        $this->seedStoreData($tienda2);

        $this->call(ProductoImagenesSeeder::class);

        $this->command?->info(
            'Usuarios demo: superadmin@minimarket.test, admin@minimarket.test, cajero@minimarket.test, demo@example.com, another@example.com (contraseña: password).'
        );
    }

    /**
     * Create or refresh the demo users that belong to a store.
     *
     * @param  array<string, array{0: string, 1: string}>  $users  name and role keyed by email.
     */
    private function seedUsers(Tienda $tienda, array $users): void
    {
        foreach ($users as $email => [$name, $rol]) {
            $this->seedUser($email, $name, $rol, $tienda->id);
        }
    }

    /**
     * Create the demo user, or update its profile without touching its password.
     */
    private function seedUser(string $email, string $name, string $rol, ?int $tiendaId): void
    {
        $user = User::firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;

        $user->fill([
            'name' => $name,
            'rol' => $rol,
            'tienda_id' => $tiendaId,
        ]);

        if ($isNew) {
            $user->password = 'password';
        }

        $user->email_verified_at ??= now();

        $user->save();
    }

    /**
     * Seed the demo catalog, purchases and sales of a store exactly once.
     */
    private function seedStoreData(Tienda $tienda): void
    {
        if (Producto::where('tienda_id', $tienda->id)->exists()) {
            $this->command?->info("{$tienda->nombre} ya tiene datos: se omite el catálogo de ejemplo.");

            return;
        }

        $categorias = collect([
            'Bebidas',
            'Abarrotes',
            'Lácteos',
            'Snacks',
            'Limpieza',
            'Cuidado personal',
            'Panadería',
            'Congelados',
        ])->mapWithKeys(fn (string $nombre) => [
            $nombre => Categoria::create([
                'tienda_id' => $tienda->id,
                'nombre' => $nombre,
                'descripcion' => "Productos de {$nombre}",
            ]),
        ]);

        $productos = [
            ['Bebidas', 'Inca Kola 500 ml', 'INCA-500', 3.00, 2.20, 48, 12],
            ['Bebidas', 'Coca-Cola 500 ml', 'COCA-500', 3.00, 2.20, 36, 12],
            ['Bebidas', 'Agua San Luis 625 ml', 'SANL-625', 1.50, 0.90, 60, 20],
            ['Bebidas', 'Chicha Morada 1 L', 'CHIC-1L', 4.50, 3.00, 24, 8],
            ['Bebidas', 'Fanta 500 ml', 'FANT-500', 3.00, 2.20, 24, 8],
            ['Bebidas', 'Sprite 500 ml', 'SPRI-500', 3.00, 2.20, 24, 8],
            ['Abarrotes', 'Arroz Costeño 1 kg', 'ARRO-1K', 5.20, 4.50, 40, 10],
            ['Abarrotes', 'Azúcar rubia 1 kg', 'AZUC-1K', 4.50, 3.80, 35, 10],
            ['Abarrotes', 'Aceite Primor 1 L', 'ACEI-1L', 9.90, 8.50, 30, 8],
            ['Abarrotes', 'Fideos Don Vittorio 500 g', 'FIDE-500', 2.80, 2.10, 50, 12],
            ['Abarrotes', 'Atún Florida 170 g', 'ATUN-170', 6.50, 5.20, 30, 8],
            ['Abarrotes', 'Leche Gloria 400 g', 'LECH-400', 5.50, 4.60, 36, 10],
            ['Abarrotes', 'Sal Emsal 1 kg', 'SAL-1K', 1.50, 1.00, 25, 8],
            ['Abarrotes', 'Harina Blanca Flor 1 kg', 'HARI-1K', 4.20, 3.40, 20, 6],
            ['Lácteos', 'Yogurt Gloria 1 L', 'YOGU-1L', 6.90, 5.50, 20, 6],
            ['Lácteos', 'Queso fresco 250 g', 'QUES-250', 8.50, 7.00, 15, 5],
            ['Lácteos', 'Mantequilla Gloria 200 g', 'MANT-200', 7.90, 6.40, 18, 5],
            ['Snacks', 'Galletas Soda Field 6 un', 'SODY-6', 2.50, 1.80, 40, 10],
            ['Snacks', 'Chocolate Sublime 30 g', 'SUBL-30', 1.50, 1.00, 50, 15],
            ['Snacks', 'Papas Lays 45 g', 'LAYS-45', 2.00, 1.40, 45, 12],
            ['Snacks', 'Galletas Oreo 6 un', 'OREO-6', 3.50, 2.60, 30, 8],
            ['Limpieza', 'Detergente Bolívar 900 g', 'DETE-900', 9.50, 8.00, 20, 6],
            ['Limpieza', 'Papel higiénico Suave 4 rollos', 'PAPE-4', 6.90, 5.60, 25, 8],
            ['Limpieza', 'Lavavajillas Ayudín 500 ml', 'AYUD-500', 5.50, 4.30, 18, 6],
            ['Limpieza', 'Lejía Clorox 1 L', 'LEJI-1L', 4.20, 3.20, 22, 6],
            ['Cuidado personal', 'Jabón Dove 90 g', 'JABO-90', 3.90, 3.00, 24, 8],
            ['Cuidado personal', 'Shampoo Sedal 340 ml', 'SHAM-340', 12.90, 10.50, 15, 5],
            ['Cuidado personal', 'Pasta dental Colgate 90 g', 'PAST-90', 5.50, 4.40, 20, 6],
            ['Panadería', 'Pan francés unidad', 'PAN-FR', 0.30, 0.20, 100, 30],
            ['Panadería', 'Pan de molde Bimbo 500 g', 'PANB-500', 7.50, 6.20, 15, 5],
            ['Congelados', 'Nuggets de pollo 500 g', 'NUGE-500', 12.90, 10.50, 12, 4],
            ['Congelados', "Helado D'Onofrio 1 L", 'HELA-1L', 11.90, 9.50, 10, 4],
        ];

        $productosCreados = collect($productos)->map(fn (array $row, int $index) => Producto::create([
            'tienda_id' => $tienda->id,
            'categoria_id' => $categorias[$row[0]]->id,
            'nombre' => $row[1],
            'sku' => $row[2],
            'codigo_barras' => sprintf('200%010d', $index + 1),
            'precio' => $row[3],
            'costo' => $row[4],
            'stock' => $row[5],
            'stock_minimo' => $row[6],
            'activo' => true,
        ]));

        $productosCreados->each(function (Producto $producto) use ($tienda) {
            if ($producto->stock > 0) {
                MovimientoInventario::create([
                    'tienda_id' => $tienda->id,
                    'producto_id' => $producto->id,
                    'tipo' => 'entrada_manual',
                    'direccion' => 'entrada',
                    'cantidad' => $producto->stock,
                    'motivo' => 'Stock inicial',
                    'user_id' => null,
                ]);
            }
        });

        $proveedores = collect([
            ['Distribuidora Andina S.A.C.', 'ventas@distribuidoraandina.pe', '20123456789'],
            ['Comercial San Martín', 'compras@comercialsanmartin.pe', '20234567890'],
            ['Alimentos del Sur', 'contacto@alimentosdelsur.pe', '20345678901'],
        ])->map(fn (array $row) => Proveedor::create([
            'tienda_id' => $tienda->id,
            'nombre' => $row[0],
            'email' => $row[1],
            'telefono' => '+51 1 555 0'.rand(100, 999),
            'contacto' => 'Área de ventas',
            'direccion' => 'Av. Industrial 123, Lima',
            'ruc' => $row[2],
            'condiciones_pago' => 'Crédito 30 días',
            'activo' => true,
        ]));

        $resolver = app(ClienteResolver::class);
        $resolver->consumidorFinal($tienda->id);

        $clientes = collect([
            ['María Quispe', '12345678'],
            ['Juan Pérez', '87654321'],
            ['Bodega Los Andes', '20111222333'],
        ])->map(fn (array $row) => $resolver->resolver($tienda->id, $row[1], $row[0]));

        // Compras de ejemplo.
        for ($i = 1; $i <= 4; $i++) {
            $fechaOrden = now()->subDays(rand(5, 25));
            $compra = Compra::create([
                'tienda_id' => $tienda->id,
                'proveedor_id' => $proveedores->random()->id,
                'numero_orden' => sprintf('OC-%04d', $i),
                'estado' => $i === 4 ? 'pending' : 'received',
                'fecha_orden' => $fechaOrden->toDateString(),
                'fecha_entrega_esperada' => $fechaOrden->copy()->addDays(3)->toDateString(),
                'fecha_entrega_real' => $i === 4 ? null : $fechaOrden->copy()->addDays(2)->toDateString(),
                'notas' => 'Reposición de stock',
                'inventario_procesado' => $i !== 4,
            ]);

            foreach ($productosCreados->random(rand(3, 6)) as $producto) {
                $cantidad = rand(5, 20);

                DetalleCompra::create([
                    'compra_id' => $compra->id,
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => (float) $producto->costo,
                    'total' => round($cantidad * (float) $producto->costo, 2),
                    'cantidad_recibida' => $i === 4 ? 0 : $cantidad,
                ]);
            }

            $compra->calcularTotales();
        }

        // Ventas de ejemplo.
        for ($i = 1; $i <= 8; $i++) {
            $fecha = now()->subDays(rand(0, 28));
            $estado = $i <= 6 ? 'paid' : 'pending';

            $venta = Venta::create([
                'tienda_id' => $tienda->id,
                'cliente_id' => $clientes->random()->id,
                'numero_comprobante' => sprintf('VTA-%04d', $i),
                'estado' => $estado,
                'origen' => 'manual',
                'metodo_pago' => collect(Venta::METODOS_PAGO)->random(),
                'fecha_emision' => $fecha->toDateString(),
                'fecha_pago' => $estado === 'paid' ? $fecha->toDateString() : null,
                'notas' => 'Venta de ejemplo',
            ]);

            foreach ($productosCreados->random(rand(1, 4)) as $producto) {
                $cantidad = rand(1, 4);

                DetalleVenta::create([
                    'venta_id' => $venta->id,
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => (float) $producto->precio,
                    'total' => round($cantidad * (float) $producto->precio, 2),
                ]);
            }

            $venta->calcularTotales();

            $venta->update([
                'monto_pagado' => $estado === 'paid' ? $venta->total : 0,
            ]);
        }
    }
}
