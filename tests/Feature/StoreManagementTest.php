<?php

namespace Tests\Feature;

use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreManagementTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create([
            'tienda_id' => null,
            'role' => User::ROLE_SUPERADMIN,
        ]);
    }

    private function storePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Tienda Nueva',
            'email' => 'nueva@tienda.test',
            'phone' => '3001234567',
            'address' => 'Calle 1 # 2-3',
            'max_cashiers' => 4,
            'admin_name' => 'Administrador Nuevo',
            'admin_email' => 'admin.nuevo@tienda.test',
            'admin_password' => 'password',
            'admin_password_confirmation' => 'password',
        ], $overrides);
    }

    public function test_superadmin_crea_una_tienda_con_su_administrador(): void
    {
        $response = $this->actingAs($this->superAdmin())
            ->post('/tiendas', $this->storePayload());

        $response->assertRedirect('/tiendas');

        $store = Tienda::where('email', 'nueva@tienda.test')->firstOrFail();
        $this->assertSame(4, $store->max_cajeros);

        $admin = User::where('email', 'admin.nuevo@tienda.test')->firstOrFail();
        $this->assertSame($store->id, $admin->tienda_id);
        $this->assertSame(User::ROLE_ADMIN, $admin->rol);
    }

    public function test_superadmin_ve_el_listado_de_tiendas(): void
    {
        Tienda::factory()->create();

        $response = $this->actingAs($this->superAdmin())->get('/tiendas');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Stores/Index')
            ->has('stores.data'));
    }

    public function test_admin_y_cajero_no_pueden_gestionar_tiendas(): void
    {
        $tenant = Tienda::factory()->create();
        $admin = User::factory()->create([
            'tienda_id' => $tenant->id,
            'role' => User::ROLE_ADMIN,
        ]);
        $cashier = User::factory()->create([
            'tienda_id' => $tenant->id,
            'role' => User::ROLE_CASHIER,
        ]);

        foreach ([$admin, $cashier] as $user) {
            $this->actingAs($user)->get('/tiendas')->assertForbidden();
            $this->actingAs($user)->get('/tiendas/create')->assertForbidden();
            $this->actingAs($user)
                ->post('/tiendas', $this->storePayload())
                ->assertForbidden();
        }

        $this->assertDatabaseMissing('tiendas', ['email' => 'nueva@tienda.test']);
    }

    public function test_superadmin_ve_su_panel_en_el_dashboard(): void
    {
        Tienda::factory()->create();

        $this->actingAs($this->superAdmin())->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('platform')
                ->has('platform.stores'));
    }

    public function test_superadmin_no_accede_a_las_rutas_de_tienda(): void
    {
        $this->actingAs($this->superAdmin())->get('/punto-de-venta')->assertForbidden();
        $this->actingAs($this->superAdmin())->get('/usuarios')->assertForbidden();
    }

    public function test_superadmin_puede_editar_el_limite_de_cajeros(): void
    {
        $store = Tienda::factory()->create(['max_cajeros' => 2]);

        $response = $this->actingAs($this->superAdmin())
            ->put("/tiendas/{$store->id}", [
                'name' => $store->nombre,
                'email' => $store->email,
                'max_cashiers' => 7,
                'is_active' => true,
            ]);

        $response->assertRedirect('/tiendas');
        $this->assertSame(7, $store->refresh()->max_cajeros);
    }

    public function test_no_se_puede_bajar_el_limite_por_debajo_de_los_cajeros_actuales(): void
    {
        $store = Tienda::factory()->create(['max_cajeros' => 3]);

        User::factory()->count(2)->create([
            'tienda_id' => $store->id,
            'role' => User::ROLE_CASHIER,
        ]);

        $response = $this->actingAs($this->superAdmin())
            ->put("/tiendas/{$store->id}", [
                'name' => $store->nombre,
                'email' => $store->email,
                'max_cashiers' => 1,
                'is_active' => true,
            ]);

        $response->assertSessionHasErrors('max_cashiers');
        $this->assertSame(3, $store->refresh()->max_cajeros);
    }

    public function test_superadmin_desactiva_una_tienda_sin_borrarla(): void
    {
        $store = Tienda::factory()->create(['activo' => true]);

        $this->actingAs($this->superAdmin())
            ->delete("/tiendas/{$store->id}")
            ->assertRedirect('/tiendas');

        $this->assertFalse($store->refresh()->activo);
        $this->assertNotSoftDeleted('tiendas', ['id' => $store->id]);
    }
}
