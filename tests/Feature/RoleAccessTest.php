<?php

namespace Tests\Feature;

use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        $tenant = Tienda::factory()->create();

        return User::factory()->create([
            'tienda_id' => $tenant->id,
            'role' => $role,
        ]);
    }

    public function test_cajero_no_puede_acceder_al_catalogo_ni_inventario(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER);

        $this->actingAs($cashier)->get('/categorias')->assertForbidden();
        $this->actingAs($cashier)->get('/proveedores')->assertForbidden();
        $this->actingAs($cashier)->get('/productos')->assertForbidden();
        $this->actingAs($cashier)->get('/compras')->assertForbidden();
    }

    public function test_cajero_no_puede_ver_reportes(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER);

        $this->actingAs($cashier)->get('/reportes')->assertForbidden();
        $this->actingAs($cashier)->get('/reportes/export')->assertForbidden();
    }

    public function test_cajero_no_puede_editar_la_tienda(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER);

        $this->actingAs($cashier)->get('/mi-tienda')->assertForbidden();
        $this->actingAs($cashier)->put('/mi-tienda', [
            'name' => 'Tienda hackeada',
            'email' => 'hackeada@example.com',
        ])->assertForbidden();
    }

    public function test_cajero_puede_operar_pos_ventas_y_devoluciones(): void
    {
        $cashier = $this->makeUser(User::ROLE_CASHIER);

        $this->actingAs($cashier)->get('/punto-de-venta')->assertOk();
        $this->actingAs($cashier)->get('/ventas')->assertOk();
        $this->actingAs($cashier)->get('/clientes')->assertForbidden();
        $this->actingAs($cashier)->get('/devoluciones')->assertOk();
    }

    public function test_admin_puede_acceder_al_catalogo_y_reportes(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);

        $this->actingAs($admin)->get('/categorias')->assertOk();
        $this->actingAs($admin)->get('/proveedores')->assertOk();
        $this->actingAs($admin)->get('/productos')->assertOk();
        $this->actingAs($admin)->get('/compras')->assertOk();
        $this->actingAs($admin)->get('/reportes')->assertOk();
    }

    public function test_admin_puede_editar_la_tienda(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN);

        $this->actingAs($admin)->get('/mi-tienda')->assertOk();
    }
}
