<?php

namespace Tests\Feature;

use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Tienda $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tienda::factory()->create([
            'name' => 'Tienda Original',
            'email' => 'original@example.com',
        ]);
        $this->user = User::factory()->create(['tienda_id' => $this->tenant->id]);
    }

    public function test_usuario_puede_ver_la_configuracion_de_su_tienda(): void
    {
        $response = $this->actingAs($this->user)->get('/mi-tienda');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('settings/Tenant')
            ->where('tenant.name', 'Tienda Original'));
    }

    public function test_usuario_puede_actualizar_su_tienda(): void
    {
        $response = $this->actingAs($this->user)->put('/mi-tienda', [
            'name' => 'Tienda Nueva',
            'email' => 'nueva@example.com',
            'phone' => '3001234567',
            'address' => 'Calle 10 # 20-30',
        ]);

        $response->assertRedirect(route('mi-tienda.edit'));
        $this->assertDatabaseHas('tiendas', [
            'id' => $this->tenant->id,
            'nombre' => 'Tienda Nueva',
            'email' => 'nueva@example.com',
            'telefono' => '3001234567',
        ]);
    }

    public function test_validacion_nombre_requerido(): void
    {
        $response = $this->actingAs($this->user)->put('/mi-tienda', [
            'name' => '',
            'email' => $this->tenant->email,
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_validacion_correo_duplicado_de_otra_tienda(): void
    {
        Tienda::factory()->create(['email' => 'ocupado@example.com']);

        $response = $this->actingAs($this->user)->put('/mi-tienda', [
            'name' => $this->tenant->nombre,
            'email' => 'ocupado@example.com',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_solo_actualiza_la_tienda_del_usuario(): void
    {
        $otherTenant = Tienda::factory()->create(['name' => 'Otra Tienda']);

        $this->actingAs($this->user)->put('/mi-tienda', [
            'name' => 'Tienda Actualizada',
            'email' => 'actualizada@example.com',
        ]);

        $this->assertEquals('Tienda Actualizada', $this->tenant->fresh()->nombre);
        $this->assertEquals('Otra Tienda', $otherTenant->fresh()->nombre);
    }

    public function test_invitado_no_puede_acceder(): void
    {
        $this->get('/mi-tienda')->assertRedirect(route('login'));
    }
}
