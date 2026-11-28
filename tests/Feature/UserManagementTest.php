<?php

namespace Tests\Feature;

use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private Tienda $tenant;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tienda::factory()->create();
        $this->admin = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_admin_puede_ver_el_listado_de_usuarios(): void
    {
        $response = $this->actingAs($this->admin)->get('/usuarios');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Users/Index')
            ->has('users.data'));
    }

    public function test_cajero_no_puede_gestionar_usuarios(): void
    {
        $cashier = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'role' => User::ROLE_CASHIER,
        ]);

        $this->actingAs($cashier)->get('/usuarios')->assertForbidden();
        $this->actingAs($cashier)->get('/usuarios/create')->assertForbidden();
    }

    public function test_admin_puede_crear_un_cajero(): void
    {
        $response = $this->actingAs($this->admin)->post('/usuarios', [
            'name' => 'Carlos Cajero',
            'email' => 'carlos@example.com',
            'role' => User::ROLE_CASHIER,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect('/usuarios');

        $user = User::where('email', 'carlos@example.com')->firstOrFail();
        $this->assertSame($this->tenant->id, $user->tienda_id);
        $this->assertSame(User::ROLE_CASHIER, $user->rol);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_no_permite_correo_duplicado(): void
    {
        User::factory()->create(['email' => 'repetido@example.com']);

        $this->actingAs($this->admin)->post('/usuarios', [
            'name' => 'Otro Usuario',
            'email' => 'repetido@example.com',
            'role' => User::ROLE_CASHIER,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_puede_actualizar_un_usuario_de_su_tienda(): void
    {
        $cashier = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'role' => User::ROLE_CASHIER,
        ]);

        $this->actingAs($this->admin)->put("/usuarios/{$cashier->id}", [
            'name' => 'Cajero Actualizado',
            'email' => $cashier->email,
            'role' => User::ROLE_ADMIN,
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect('/usuarios');

        $cashier->refresh();
        $this->assertSame('Cajero Actualizado', $cashier->name);
        $this->assertSame(User::ROLE_ADMIN, $cashier->rol);
    }

    public function test_no_puede_gestionar_usuarios_de_otra_tienda(): void
    {
        $otherTenant = Tienda::factory()->create();
        $foreign = User::factory()->create(['tienda_id' => $otherTenant->id]);

        $this->actingAs($this->admin)->get("/usuarios/{$foreign->id}/edit")->assertNotFound();
        $this->actingAs($this->admin)->delete("/usuarios/{$foreign->id}")->assertNotFound();
    }

    public function test_admin_no_puede_eliminarse_a_si_mismo(): void
    {
        $this->actingAs($this->admin)
            ->delete("/usuarios/{$this->admin->id}")
            ->assertRedirect('/usuarios');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_puede_eliminar_un_cajero(): void
    {
        $cashier = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'role' => User::ROLE_CASHIER,
        ]);

        $this->actingAs($this->admin)
            ->delete("/usuarios/{$cashier->id}")
            ->assertRedirect('/usuarios');

        $this->assertDatabaseMissing('users', ['id' => $cashier->id]);
    }
}
