<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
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

    public function test_admin_puede_ver_los_clientes_de_su_tienda(): void
    {
        Cliente::factory(5)
            ->for($this->tenant)
            ->create();

        $response = $this->actingAs($this->user)->get('/clientes');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Customers/Index')
            ->has('customers.data', 5));
    }

    public function test_admin_no_ve_clientes_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        Cliente::factory(3)
            ->for($otherTenant)
            ->create();

        $response = $this->actingAs($this->user)->get('/clientes');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->has('customers.data', 0));
    }

    public function test_no_muestra_el_cliente_generico(): void
    {
        Cliente::factory()
            ->for($this->tenant)
            ->create(['es_generico' => true, 'numero_documento' => null, 'nombre' => 'Consumidor final']);
        Cliente::factory()
            ->for($this->tenant)
            ->create(['es_generico' => false]);

        $response = $this->actingAs($this->user)->get('/clientes');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->has('customers.data', 1));
    }

    public function test_cajero_no_puede_ver_clientes(): void
    {
        $cashier = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'rol' => User::ROLE_CASHIER,
        ]);

        $this->actingAs($cashier)->get('/clientes')->assertForbidden();
    }

    public function test_no_existe_alta_manual_de_clientes(): void
    {
        $response = $this->actingAs($this->user)->post('/clientes', [
            'name' => 'Cliente manual',
            'email' => 'manual@example.com',
        ]);

        $response->assertStatus(405);
    }
}
