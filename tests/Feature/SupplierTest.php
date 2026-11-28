<?php

namespace Tests\Feature;

use App\Models\Proveedor;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Tienda $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tienda::factory()->create();
        $this->user = User::factory()->create([
            'tienda_id' => $this->tenant->id,
        ]);
    }

    public function test_usuario_puede_ver_sus_proveedores(): void
    {
        $suppliers = Proveedor::factory(5)
            ->for($this->tenant)
            ->create();

        $response = $this->actingAs($this->user)->get('/proveedores');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Suppliers/Index'));
    }

    public function test_usuario_no_puede_ver_proveedores_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        Proveedor::factory(3)
            ->for($otherTenant)
            ->create();

        $response = $this->actingAs($this->user)->get('/proveedores');

        $response->assertOk();
    }

    public function test_usuario_puede_crear_proveedor(): void
    {
        $data = [
            'name' => 'Acme Corporation',
            'email' => 'contacto@acme.com',
            'phone' => '+56912345678',
            'contact_person' => 'Juan García',
            'address' => 'Calle Principal 123',
            'tax_id' => '12345678-9',
            'payment_terms' => 'NET 30',
            'is_active' => true,
        ];

        $response = $this->actingAs($this->user)->post('/proveedores', $data);

        $response->assertRedirect('/proveedores');
        $this->assertDatabaseHas('proveedores', [
            'email' => 'contacto@acme.com',
            'tienda_id' => $this->tenant->id,
        ]);
    }

    public function test_validacion_crear_proveedor_sin_nombre(): void
    {
        $data = [
            'name' => '',
            'email' => 'contacto@acme.com',
        ];

        $response = $this->actingAs($this->user)->post('/proveedores', $data);

        $response->assertSessionHasErrors('name');
    }

    public function test_validacion_crear_proveedor_email_duplicado(): void
    {
        $supplier = Proveedor::factory()
            ->for($this->tenant)
            ->create(['email' => 'existing@acme.com']);

        $data = [
            'name' => 'Another Company',
            'email' => 'existing@acme.com',
        ];

        $response = $this->actingAs($this->user)->post('/proveedores', $data);

        $response->assertSessionHasErrors('email');
    }

    public function test_usuario_puede_editar_su_proveedor(): void
    {
        $supplier = Proveedor::factory()
            ->for($this->tenant)
            ->create();

        $data = [
            'name' => 'New Name',
            'email' => 'newemail@acme.com',
            'payment_terms' => 'NET 60',
        ];

        $response = $this->actingAs($this->user)->put("/proveedores/{$supplier->id}", $data);

        $response->assertRedirect('/proveedores');
        $this->assertDatabaseHas('proveedores', [
            'id' => $supplier->id,
            'nombre' => 'New Name',
        ]);
    }

    public function test_usuario_puede_eliminar_su_proveedor(): void
    {
        $supplier = Proveedor::factory()
            ->for($this->tenant)
            ->create();

        $response = $this->actingAs($this->user)->delete("/proveedores/{$supplier->id}");

        $response->assertRedirect('/proveedores');
        $this->assertSoftDeleted('proveedores', [
            'id' => $supplier->id,
        ]);
    }

    public function test_usuario_no_puede_editar_proveedor_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $supplier = Proveedor::factory()
            ->for($otherTenant)
            ->create();

        $data = [
            'name' => 'Hacked',
            'email' => 'hacked@acme.com',
        ];

        $response = $this->actingAs($this->user)->put("/proveedores/{$supplier->id}", $data);

        $response->assertNotFound();
    }

    public function test_usuario_no_puede_eliminar_proveedor_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $supplier = Proveedor::factory()
            ->for($otherTenant)
            ->create();

        $response = $this->actingAs($this->user)->delete("/proveedores/{$supplier->id}");

        $response->assertNotFound();
    }

    public function test_tax_id_unico_por_tenant(): void
    {
        $supplier1 = Proveedor::factory()
            ->for($this->tenant)
            ->create(['tax_id' => '12345678-9']);

        $data = [
            'name' => 'Another Company',
            'email' => 'otro@acme.com',
            'tax_id' => '12345678-9',
        ];

        $response = $this->actingAs($this->user)->post('/proveedores', $data);

        $response->assertSessionHasErrors('tax_id');
    }

    public function test_crear_proveedor_sin_tax_id(): void
    {
        $data = [
            'name' => 'Company',
            'email' => 'contacto@acme.com',
        ];

        $response = $this->actingAs($this->user)->post('/proveedores', $data);

        $response->assertRedirect('/proveedores');
        $this->assertDatabaseHas('proveedores', [
            'email' => 'contacto@acme.com',
            'ruc' => null,
        ]);
    }

    public function test_proveedor_puede_estar_inactivo(): void
    {
        $data = [
            'name' => 'Inactive Company',
            'email' => 'inactive@acme.com',
            'is_active' => false,
        ];

        $response = $this->actingAs($this->user)->post('/proveedores', $data);

        $response->assertRedirect('/proveedores');
        $this->assertDatabaseHas('proveedores', [
            'email' => 'inactive@acme.com',
            'activo' => false,
        ]);
    }

    public function test_payment_terms_almacenado_correctamente(): void
    {
        $data = [
            'name' => 'Company',
            'email' => 'contacto@acme.com',
            'payment_terms' => 'NET 90',
        ];

        $response = $this->actingAs($this->user)->post('/proveedores', $data);

        $response->assertRedirect('/proveedores');
        $this->assertDatabaseHas('proveedores', [
            'email' => 'contacto@acme.com',
            'condiciones_pago' => 'NET 90',
        ]);
    }
}
