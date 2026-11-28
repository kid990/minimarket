<?php

namespace Tests\Feature;

use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierLimitTest extends TestCase
{
    use RefreshDatabase;

    private Tienda $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tienda::factory()->create(['max_cashiers' => 1]);
        $this->admin = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function cashierPayload(string $email = 'cajero.nuevo@tienda.test'): array
    {
        return [
            'name' => 'Cajero Nuevo',
            'email' => $email,
            'role' => User::ROLE_CASHIER,
            'password' => 'password',
            'password_confirmation' => 'password',
        ];
    }

    public function test_admin_puede_crear_cajeros_dentro_del_limite(): void
    {
        $this->actingAs($this->admin)
            ->post('/usuarios', $this->cashierPayload())
            ->assertRedirect('/usuarios');

        $this->assertDatabaseHas('users', [
            'email' => 'cajero.nuevo@tienda.test',
            'rol' => User::ROLE_CASHIER,
        ]);
    }

    public function test_admin_no_puede_superar_el_limite_de_cajeros(): void
    {
        User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'role' => User::ROLE_CASHIER,
        ]);

        $response = $this->actingAs($this->admin)
            ->post('/usuarios', $this->cashierPayload());

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'cajero.nuevo@tienda.test']);
    }

    public function test_el_limite_lo_amplia_el_superadmin(): void
    {
        User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'role' => User::ROLE_CASHIER,
        ]);

        $this->tenant->update(['max_cashiers' => 2]);

        $this->actingAs($this->admin)
            ->post('/usuarios', $this->cashierPayload())
            ->assertRedirect('/usuarios');

        $this->assertDatabaseHas('users', [
            'email' => 'cajero.nuevo@tienda.test',
        ]);
    }
}
