<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Tienda;
use App\Services\Media\MediaService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

class ProductoImagenesSeeder extends Seeder
{
    /**
     * Attach the 50 catalog images to existing products or create the missing ones.
     */
    public function run(): void
    {
        $directorio = base_path('img-productos');

        if (! is_dir($directorio)) {
            $this->command?->warn('No existe la carpeta img-productos. Se omite la carga de imágenes.');

            return;
        }

        $media = app(MediaService::class);
        $filas = $this->productos();

        Tienda::query()->each(function (Tienda $tienda) use ($media, $filas, $directorio) {
            $categorias = collect([
                'Bebidas',
                'Lácteos',
                'Abarrotes',
                'Snacks',
                'Limpieza',
                'Cuidado personal',
                'Panadería',
                'Hogar',
                'Embutidos',
            ])->mapWithKeys(fn (string $nombre) => [
                $nombre => Categoria::firstOrCreate(
                    ['tienda_id' => $tienda->id, 'nombre' => $nombre],
                    ['descripcion' => "Productos de {$nombre}"],
                ),
            ]);

            foreach ($filas as $indice => $fila) {
                [$categoria, $nombre, $sku, $precio, $costo, $stock, $minimo, $archivo, $alias] = $fila;

                $producto = Producto::withoutGlobalScopes()
                    ->where('tienda_id', $tienda->id)
                    ->whereIn('nombre', array_merge([$nombre], $alias))
                    ->first();

                if (! $producto) {
                    $producto = Producto::create([
                        'tienda_id' => $tienda->id,
                        'categoria_id' => $categorias[$categoria]->id,
                        'nombre' => $nombre,
                        'sku' => $sku,
                        'codigo_barras' => sprintf('300%010d', $indice + 1),
                        'precio' => $precio,
                        'costo' => $costo,
                        'stock' => $stock,
                        'stock_minimo' => $minimo,
                        'activo' => true,
                    ]);

                    if ($stock > 0) {
                        MovimientoInventario::create([
                            'tienda_id' => $tienda->id,
                            'producto_id' => $producto->id,
                            'tipo' => 'entrada_manual',
                            'direccion' => 'entrada',
                            'cantidad' => $stock,
                            'costo_unitario' => $costo,
                            'motivo' => 'Stock inicial con imagen de catálogo',
                            'user_id' => null,
                        ]);
                    }
                }

                if ($producto->ruta_imagen) {
                    continue;
                }

                $origen = $directorio.DIRECTORY_SEPARATOR.$archivo;

                if (! is_file($origen)) {
                    $this->command?->warn("No se encontró la imagen {$archivo}.");

                    continue;
                }

                try {
                    $subida = new UploadedFile($origen, $archivo, 'image/webp', null, true);
                    $paths = $media->uploadImage($subida, 'products', $tienda->id);

                    $producto->update([
                        'ruta_imagen' => $paths['original'],
                        'ruta_miniatura' => $paths['thumbnail'],
                    ]);
                } catch (\Throwable $exception) {
                    $this->command?->warn("No se pudo cargar {$archivo}: {$exception->getMessage()}");
                }
            }
        });

        $this->command?->info('Imágenes de catálogo procesadas para las tiendas existentes.');
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string, 3: float, 4: float, 5: int, 6: int, 7: string, 8: array<int, string>}>
     */
    private function productos(): array
    {
        return [
            ['Bebidas', 'Inca Kola 500 ml', 'INCA-500', 3.00, 2.20, 48, 12, '01-inca-kola-500ml.webp', []],
            ['Bebidas', 'Coca-Cola 500 ml', 'COCA-500', 3.00, 2.20, 36, 12, '02-coca-cola-500ml.webp', []],
            ['Bebidas', 'Pepsi 500 ml', 'PEPS-500', 3.00, 2.20, 24, 8, '03-pepsi-500ml.webp', []],
            ['Bebidas', 'Fanta naranja 500 ml', 'FANT-500', 3.00, 2.20, 24, 8, '04-fanta-naranja-500ml.webp', ['Fanta 500 ml']],
            ['Bebidas', 'Sprite 500 ml', 'SPRI-500', 3.00, 2.20, 24, 8, '05-sprite-500ml.webp', []],
            ['Bebidas', 'Agua San Mateo 625 ml', 'SANM-625', 1.50, 0.90, 48, 12, '06-agua-san-mateo-625ml.webp', []],
            ['Bebidas', 'Agua Cielo 600 ml', 'CIEL-600', 1.20, 0.70, 48, 12, '07-agua-cielo-600ml.webp', []],
            ['Bebidas', 'Frugos del Valle 300 ml', 'FRUG-300', 2.50, 1.80, 24, 8, '08-frugos-300ml.webp', []],
            ['Bebidas', 'Pulp 300 ml', 'PULP-300', 2.50, 1.80, 24, 8, '09-pulp-300ml.webp', []],
            ['Bebidas', 'Gatorade 500 ml', 'GATO-500', 4.00, 3.00, 24, 8, '10-gatorade-500ml.webp', []],
            ['Bebidas', 'Cerveza Pilsen 650 ml', 'PILS-650', 6.00, 4.80, 24, 8, '11-pilsen-650ml.webp', []],
            ['Bebidas', 'Cerveza Cristal 650 ml', 'CRIS-650', 5.50, 4.40, 24, 8, '12-cristal-650ml.webp', []],
            ['Lácteos', 'Leche Gloria entera 400 g', 'LECH-400', 5.50, 4.60, 36, 10, '13-leche-gloria-400g.webp', ['Leche Gloria 400 g']],
            ['Lácteos', 'Leche Pura Vida 1 L', 'PURA-1L', 5.50, 4.50, 24, 8, '14-leche-pura-vida-1l.webp', []],
            ['Lácteos', 'Yogurt Gloria fresa 1 L', 'YOGU-1L', 6.90, 5.50, 20, 6, '15-yogurt-gloria-fresa-1l.webp', ['Yogurt Gloria 1 L']],
            ['Lácteos', 'Yogurt Laive vainilla 1 L', 'YOGL-1L', 6.90, 5.50, 18, 6, '16-yogurt-laive-vainilla-1l.webp', []],
            ['Lácteos', 'Queso fresco Laive 250 g', 'QUES-250', 8.50, 7.00, 15, 5, '17-queso-laive-250g.webp', ['Queso fresco 250 g']],
            ['Lácteos', 'Mantequilla Gloria 200 g', 'MANT-200', 7.90, 6.40, 18, 5, '18-mantequilla-gloria-200g.webp', []],
            ['Lácteos', 'Huevos San Fernando 12 unidades', 'HUEV-12', 12.90, 11.00, 20, 6, '19-huevos-san-fernando-12.webp', []],
            ['Abarrotes', 'Arroz Costeño 1 kg', 'ARRO-1K', 5.20, 4.50, 40, 10, '20-arroz-costeno-1kg.webp', []],
            ['Abarrotes', 'Azúcar rubia 1 kg', 'AZUC-1K', 4.50, 3.80, 35, 10, '21-azucar-rubia-1kg.webp', []],
            ['Abarrotes', 'Aceite Primor 1 L', 'ACEI-1L', 9.90, 8.50, 30, 8, '22-aceite-primor-1l.webp', []],
            ['Abarrotes', 'Fideos Don Vittorio 500 g', 'FIDE-500', 2.80, 2.10, 50, 12, '23-fideos-don-vittorio-500g.webp', []],
            ['Abarrotes', 'Atún Florida 170 g', 'ATUN-170', 6.50, 5.20, 30, 8, '24-atun-florida-170g.webp', []],
            ['Abarrotes', 'Atún Real 170 g', 'ATUR-170', 6.50, 5.20, 24, 8, '25-atun-real-170g.webp', []],
            ['Abarrotes', 'Sal Emsal 1 kg', 'SAL-1K', 1.50, 1.00, 25, 8, '26-sal-emsal-1kg.webp', []],
            ['Abarrotes', 'Mayonesa Alacena 200 g', 'MAYO-200', 6.50, 5.00, 18, 6, '27-mayonesa-alacena-200g.webp', []],
            ['Abarrotes', 'Kétchup Alacena 200 g', 'KETC-200', 6.00, 4.70, 18, 6, '28-ketchup-alacena-200g.webp', []],
            ['Abarrotes', 'Café Altomayo 50 g', 'ALTO-50', 8.90, 7.00, 15, 5, '29-cafe-altomayo-50g.webp', []],
            ['Abarrotes', 'Café Nescafé 50 g', 'NESC-50', 9.90, 8.00, 15, 5, '30-cafe-nescafe-50g.webp', []],
            ['Panadería', 'Pan Bimbo blanco 500 g', 'PANB-500', 7.50, 6.20, 15, 5, '31-pan-bimbo-500g.webp', ['Pan de molde Bimbo 500 g']],
            ['Snacks', 'Galletas Soda Field 6 pack', 'SODY-6', 2.50, 1.80, 40, 10, '32-soda-field-6pack.webp', ['Galletas Soda Field 6 un']],
            ['Snacks', 'Galletas Casino chocolate', 'CASI-CH', 2.00, 1.40, 30, 8, '33-casino-chocolate.webp', []],
            ['Snacks', 'Galletas Oreo 108 g', 'OREO-108', 3.50, 2.60, 30, 8, '34-oreo-108g.webp', []],
            ['Snacks', 'Chocolate Sublime 30 g', 'SUBL-30', 1.50, 1.00, 50, 15, '35-sublime-30g.webp', []],
            ['Snacks', 'Chocolate Princesa 30 g', 'PRIN-30', 1.50, 1.00, 40, 12, '36-princesa-30g.webp', []],
            ['Snacks', 'Papas Lays clásicas 45 g', 'LAYS-45', 2.00, 1.40, 45, 12, '37-lays-45g.webp', ['Papas Lays 45 g']],
            ['Snacks', 'Papas Pringles 100 g', 'PRIN-100', 7.90, 6.20, 18, 6, '38-pringles-100g.webp', []],
            ['Snacks', 'Maní Karinto 100 g', 'MANI-100', 2.50, 1.80, 24, 8, '39-mani-karinto-100g.webp', []],
            ['Snacks', 'Chizitos Cheetos 45 g', 'CHEE-45', 2.00, 1.40, 30, 8, '40-cheetos-45g.webp', []],
            ['Limpieza', 'Detergente Bolívar 1 kg', 'DETE-1K', 10.50, 8.80, 20, 6, '41-detergente-bolivar-1kg.webp', []],
            ['Limpieza', 'Lejía Clorox 1 L', 'LEJI-1L', 4.20, 3.20, 22, 6, '42-lejia-clorox-1l.webp', []],
            ['Limpieza', 'Papel higiénico Elite 4 rollos', 'PAPE-ELI', 6.90, 5.60, 25, 8, '43-papel-elite-4.webp', []],
            ['Cuidado personal', 'Shampoo Head & Shoulders 400 ml', 'HEAD-400', 14.90, 12.00, 12, 4, '44-head-shoulders-400ml.webp', []],
            ['Cuidado personal', 'Jabón Dove 90 g', 'JABO-90', 3.90, 3.00, 24, 8, '45-jabon-dove-90g.webp', []],
            ['Cuidado personal', 'Pasta dental Colgate 90 g', 'PAST-90', 5.50, 4.40, 20, 6, '46-colgate-90g.webp', []],
            ['Cuidado personal', 'Desodorante Rexona 150 ml', 'REXO-150', 12.90, 10.50, 12, 4, '47-rexona-150ml.webp', []],
            ['Hogar', 'Pilas Duracell AA 2 unidades', 'DURA-AA2', 8.90, 7.00, 20, 6, '48-duracell-aa-2.webp', []],
            ['Embutidos', 'Jamonada San Fernando 250 g', 'JAMO-250', 7.90, 6.30, 15, 5, '49-jamonada-san-fernando-250g.webp', []],
            ['Embutidos', 'Hot dog San Fernando 250 g', 'HOTD-250', 8.90, 7.20, 15, 5, '50-hot-dog-san-fernando-250g.webp', []],
        ];
    }
}
