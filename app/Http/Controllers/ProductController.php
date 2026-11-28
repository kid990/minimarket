<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Categoria;
use App\Models\Producto;
use App\Services\Inventario\InventarioService;
use App\Services\Media\MediaService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private MediaService $mediaService,
        private InventarioService $inventario,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Products/Index', [
            'products' => Producto::query()
                ->with('categoria')
                ->where('tienda_id', auth()->user()->tienda_id)
                ->latest()
                ->paginate(15)
                ->through(fn (Producto $producto) => $this->toArray($producto)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Products/Create', [
            'categories' => Categoria::where('tienda_id', auth()->user()->tienda_id)
                ->select('id', 'nombre')
                ->get()
                ->map(fn (Categoria $categoria) => [
                    'id' => $categoria->id,
                    'name' => $categoria->nombre,
                ]),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        unset($data['image']);

        $stockInicial = (int) ($data['stock'] ?? 0);
        unset($data['stock']);

        $attributes = $this->attributes($data);
        $attributes['tienda_id'] = auth()->user()->tienda_id;
        $attributes['stock'] = 0;

        if ($request->hasFile('image')) {
            $paths = $this->mediaService->uploadImage(
                $request->file('image'),
                'products',
                auth()->user()->tienda_id
            );
            $attributes['ruta_imagen'] = $paths['original'];
            $attributes['ruta_miniatura'] = $paths['thumbnail'];
        }

        $producto = Producto::create($attributes);

        if ($stockInicial > 0) {
            $this->inventario->entradaManual($producto, $stockInicial, 'Stock inicial');
        }

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto creado exitosamente.');
    }

    public function show(Producto $product): Response
    {
        $this->authorize('view', $product);

        $product->load('categoria');

        return Inertia::render('Products/Show', [
            'product' => $this->toArray($product) + [
                'created_at' => $product->created_at,
                'updated_at' => $product->updated_at,
            ],
        ]);
    }

    public function edit(Producto $product): Response
    {
        $this->authorize('update', $product);

        return Inertia::render('Products/Edit', [
            'product' => [
                ...$this->toArray($product),
                'category_id' => $product->categoria_id,
            ],
            'categories' => Categoria::where('tienda_id', auth()->user()->tienda_id)
                ->select('id', 'nombre')
                ->get()
                ->map(fn (Categoria $categoria) => [
                    'id' => $categoria->id,
                    'name' => $categoria->nombre,
                ]),
        ]);
    }

    public function update(ProductRequest $request, Producto $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $data = $request->validated();
        unset($data['image'], $data['stock']);

        $attributes = $this->attributes($data);

        if ($request->hasFile('image')) {
            $this->mediaService->deleteImage(
                $product->ruta_imagen,
                $product->ruta_miniatura
            );

            $paths = $this->mediaService->uploadImage(
                $request->file('image'),
                'products',
                auth()->user()->tienda_id
            );
            $attributes['ruta_imagen'] = $paths['original'];
            $attributes['ruta_miniatura'] = $paths['thumbnail'];
        }

        $product->update($attributes);

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto actualizado exitosamente.');
    }

    public function destroy(Producto $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $product->delete();

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto eliminado exitosamente.');
    }

    /**
     * Map a product to the English API shape used by Vue.
     *
     * @return array<string, mixed>
     */
    private function toArray(Producto $producto): array
    {
        return [
            'id' => $producto->id,
            'name' => $producto->nombre,
            'description' => $producto->descripcion,
            'sku' => $producto->sku,
            'barcode' => $producto->codigo_barras,
            'price' => (float) $producto->precio,
            'cost' => (float) $producto->costo,
            'stock' => $producto->stock,
            'min_stock' => $producto->stock_minimo,
            'is_active' => $producto->activo,
            'image_url' => $producto->image_url,
            'thumbnail_url' => $producto->thumbnail_url,
            'category' => $producto->categoria ? [
                'id' => $producto->categoria->id,
                'name' => $producto->categoria->nombre,
            ] : null,
        ];
    }

    /**
     * Map validated request attributes to database columns.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'categoria_id' => $data['category_id'],
            'nombre' => $data['name'],
            'descripcion' => $data['description'] ?? null,
            'sku' => $data['sku'] ?? null,
            'codigo_barras' => $data['barcode'] ?? null,
            'precio' => $data['price'],
            'costo' => $data['cost'] ?? null,
            'stock_minimo' => $data['min_stock'] ?? 0,
            'activo' => $data['is_active'] ?? true,
        ];
    }
}
