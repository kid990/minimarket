<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Tienda $tenant;

    private Categoria $categoria;

    protected function setUp(): void
    {
        parent::setUp();

        config(['media.disk' => 'public']);
        Storage::fake('public');

        $this->tenant = Tienda::factory()->create();
        $this->user = User::factory()
            ->for($this->tenant)
            ->create();
        $this->categoria = Categoria::factory()
            ->for($this->tenant)
            ->create();
    }

    public function test_usuario_puede_ver_sus_productos(): void
    {
        $productos = Producto::factory(5)
            ->for($this->tenant)
            ->for($this->categoria)
            ->create();

        $response = $this->actingAs($this->user)->get('/productos');

        $response->assertOk();
        $response->assertInertia(
            fn ($page) => $page
                ->component('Products/Index')
                ->has('products.data', 5)
                ->where('products.last_page', 1)
                ->where('products.current_page', 1)
        );
    }

    public function test_usuario_puede_ver_detalle_de_su_producto(): void
    {
        $producto = Producto::factory()
            ->for($this->tenant)
            ->for($this->categoria)
            ->create();

        $response = $this->actingAs($this->user)->get("/productos/{$producto->id}");

        $response->assertOk();
        $response->assertInertia(
            fn ($page) => $page
                ->component('Products/Show')
                ->where('product.id', $producto->id)
        );
    }

    public function test_codigo_de_barras_es_unico_por_tienda(): void
    {
        $data = [
            'name' => 'Producto con código',
            'category_id' => $this->categoria->id,
            'barcode' => '1234567890123',
            'price' => 10,
            'stock' => 5,
        ];

        $this->actingAs($this->user)->post('/productos', $data)->assertRedirect('/productos');

        $this->actingAs($this->user)
            ->post('/productos', array_merge($data, ['name' => 'Otro producto']))
            ->assertSessionHasErrors('barcode');
    }

    public function test_usuario_no_ve_productos_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCategory = Categoria::factory()
            ->for($otherTenant)
            ->create();

        Producto::factory(3)
            ->for($otherTenant)
            ->for($otherCategory)
            ->create();

        $this->actingAs($this->user)->get('/productos');

        // El global scope debe filtrar automáticamente
        $this->assertCount(0, Producto::all());
    }

    public function test_usuario_puede_crear_producto(): void
    {
        $data = [
            'name' => 'Laptop',
            'description' => 'Laptop de desarrollo',
            'category_id' => $this->categoria->id,
            'sku' => 'LAP-001',
            'price' => 1500.00,
            'cost' => 900.00,
            'stock' => 10,
            'min_stock' => 2,
            'is_active' => true,
        ];

        $response = $this->actingAs($this->user)->post('/productos', $data);

        $response->assertRedirect('/productos');

        $this->assertDatabaseHas('productos', [
            'nombre' => 'Laptop',
            'tienda_id' => $this->tenant->id,
        ]);
    }

    public function test_usuario_puede_crear_producto_con_imagen(): void
    {
        $file = UploadedFile::fake()->image('product.jpg', 800, 600);

        $data = [
            'name' => 'Monitor',
            'category_id' => $this->categoria->id,
            'price' => 300.00,
            'stock' => 5,
            'image' => $file,
        ];

        $response = $this->actingAs($this->user)->post('/productos', $data);

        $response->assertRedirect('/productos');

        $product = Producto::firstWhere('nombre', 'Monitor');
        $this->assertNotNull($product->ruta_imagen);
        $this->assertNotNull($product->ruta_miniatura);

        Storage::disk('public')->assertExists($product->ruta_imagen);
        Storage::disk('public')->assertExists($product->ruta_miniatura);
    }

    public function test_usuario_puede_editar_producto(): void
    {
        $product = Producto::factory()
            ->for($this->tenant)
            ->for($this->categoria)
            ->create(['name' => 'Old Name']);

        $data = [
            'name' => 'New Name',
            'category_id' => $this->categoria->id,
            'price' => 500.00,
            'stock' => 20,
        ];

        $response = $this->actingAs($this->user)->put("/productos/{$product->id}", $data);

        $response->assertRedirect('/productos');

        $this->assertDatabaseHas('productos', [
            'id' => $product->id,
            'nombre' => 'New Name',
        ]);
    }

    public function test_usuario_puede_eliminar_producto(): void
    {
        $product = Producto::factory()
            ->for($this->tenant)
            ->for($this->categoria)
            ->create();

        $response = $this->actingAs($this->user)->delete("/productos/{$product->id}");

        $response->assertRedirect('/productos');

        $this->assertSoftDeleted('productos', ['id' => $product->id]);
    }

    public function test_usuario_no_puede_editar_producto_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCategory = Categoria::factory()
            ->for($otherTenant)
            ->create();
        $product = Producto::factory()
            ->for($otherTenant)
            ->for($otherCategory)
            ->create();

        $data = [
            'name' => 'Hacked Name',
            'category_id' => $this->categoria->id,
            'price' => 500.00,
            'stock' => 20,
        ];

        $response = $this->actingAs($this->user)->put("/productos/{$product->id}", $data);

        // El global scope por tenant oculta el producto al usuario actual
        $response->assertNotFound();
    }

    public function test_validacion_imagen_demasiado_grande(): void
    {
        $file = UploadedFile::fake()->image('product.jpg')->size(5000); // 5MB

        $data = [
            'name' => 'Product',
            'category_id' => $this->categoria->id,
            'price' => 100.00,
            'stock' => 1,
            'image' => $file,
        ];

        $response = $this->actingAs($this->user)->post('/productos', $data);

        $response->assertSessionHasErrors('image');
    }

    public function test_elimina_imagen_anterior_al_actualizar(): void
    {
        $oldFile = UploadedFile::fake()->image('old.jpg', 800, 600);
        $newFile = UploadedFile::fake()->image('new.jpg', 800, 600);

        $product = Producto::factory()
            ->for($this->tenant)
            ->for($this->categoria)
            ->create();

        // Simular subida anterior
        $paths = $this->actingAs($this->user)->post('/productos', [
            'name' => 'Product',
            'category_id' => $this->categoria->id,
            'price' => 100.00,
            'stock' => 1,
            'image' => $oldFile,
        ]);

        $product = Producto::firstWhere('nombre', 'Product');
        $oldImagePath = $product->ruta_imagen;

        // Actualizar con nueva imagen
        $this->actingAs($this->user)->put("/productos/{$product->id}", [
            'name' => 'Product Updated',
            'category_id' => $this->categoria->id,
            'price' => 100.00,
            'stock' => 1,
            'image' => $newFile,
        ]);

        // Imagen antigua debe haber sido eliminada
        Storage::disk('public')->assertMissing($oldImagePath);
    }
}
