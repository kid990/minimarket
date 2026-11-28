<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Tienda;
use App\Models\User;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    private User $user;

    private Tienda $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tienda::factory()->create();
        $this->user = User::factory()
            ->for($this->tenant)
            ->create();
    }

    public function test_usuario_puede_ver_sus_categorias(): void
    {
        $categorias = Categoria::factory(5)
            ->for($this->tenant)
            ->create();

        $response = $this->actingAs($this->user)->get('/categorias');

        $response->assertOk();
        $response->assertInertia(
            fn ($page) => $page
                ->component('Categories/Index')
                ->has('categories.data', 5)
        );
    }

    public function test_usuario_no_ve_categorias_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();

        Categoria::factory(3)
            ->for($otherTenant)
            ->create();

        $this->actingAs($this->user)->get('/categorias');

        // El global scope debe filtrar automáticamente
        $this->assertCount(0, Categoria::all());
    }

    public function test_usuario_puede_crear_categoria(): void
    {
        $data = [
            'name' => 'Electronics',
            'description' => 'Electronic devices and accessories',
        ];

        $response = $this->actingAs($this->user)->post('/categorias', $data);

        $response->assertRedirect('/categorias');

        $this->assertDatabaseHas('categorias', [
            'nombre' => 'Electronics',
            'tienda_id' => $this->tenant->id,
        ]);
    }

    public function test_validacion_nombre_requerido(): void
    {
        $data = [
            'name' => '',
            'description' => 'Test',
        ];

        $response = $this->actingAs($this->user)->post('/categorias', $data);

        $response->assertSessionHasErrors('name');
    }

    public function test_validacion_nombre_unico_por_tenant(): void
    {
        Categoria::factory()->create([
            'tienda_id' => $this->tenant->id,
            'name' => 'Duplicate',
        ]);

        $data = [
            'name' => 'Duplicate',
            'description' => 'Should fail',
        ];

        $response = $this->actingAs($this->user)->post('/categorias', $data);

        $response->assertSessionHasErrors('name');
    }

    public function test_usuario_puede_editar_categoria(): void
    {
        $category = Categoria::factory()
            ->for($this->tenant)
            ->create(['name' => 'Old Name']);

        $data = [
            'name' => 'New Name',
            'description' => 'Updated description',
        ];

        $response = $this->actingAs($this->user)->put("/categorias/{$category->id}", $data);

        $response->assertRedirect('/categorias');

        $this->assertDatabaseHas('categorias', [
            'id' => $category->id,
            'nombre' => 'New Name',
        ]);
    }

    public function test_usuario_puede_eliminar_categoria(): void
    {
        $category = Categoria::factory()
            ->for($this->tenant)
            ->create();

        $response = $this->actingAs($this->user)->delete("/categorias/{$category->id}");

        $response->assertRedirect('/categorias');

        $this->assertSoftDeleted('categorias', ['id' => $category->id]);
    }

    public function test_usuario_no_puede_editar_categoria_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $category = Categoria::factory()
            ->for($otherTenant)
            ->create();

        $data = [
            'name' => 'Hacked',
            'description' => 'Should fail',
        ];

        $response = $this->actingAs($this->user)->put("/categorias/{$category->id}", $data);

        $response->assertNotFound();
    }

    public function test_usuario_no_puede_eliminar_categoria_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $category = Categoria::factory()
            ->for($otherTenant)
            ->create();

        $response = $this->actingAs($this->user)->delete("/categorias/{$category->id}");

        $response->assertNotFound();
    }

    public function test_muestra_cantidad_productos_por_categoria(): void
    {
        $category = Categoria::factory()
            ->for($this->tenant)
            ->create();

        // Simulamos que hay productos en esta categoría
        // (Los productos se crearían en otra prueba)

        $response = $this->actingAs($this->user)->get('/categorias');

        $response->assertOk();
        $response->assertInertia(
            fn ($page) => $page
                ->component('Categories/Index')
                ->has('categories.data.0.product_count')
        );
    }

    public function test_validacion_descripcion_max_length(): void
    {
        $data = [
            'name' => 'Test Category',
            'description' => str_repeat('a', 1001),
        ];

        $response = $this->actingAs($this->user)->post('/categorias', $data);

        $response->assertSessionHasErrors('description');
    }

    public function test_crear_categoria_sin_descripcion(): void
    {
        $data = [
            'name' => 'Simple Category',
        ];

        $response = $this->actingAs($this->user)->post('/categorias', $data);

        $response->assertRedirect('/categorias');

        $this->assertDatabaseHas('categorias', [
            'nombre' => 'Simple Category',
            'descripcion' => null,
        ]);
    }
}
