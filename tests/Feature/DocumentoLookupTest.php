<?php

namespace Tests\Feature;

use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocumentoLookupTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'services.reniec.url' => 'https://dniruc.apisperu.com/api/v1',
            'services.reniec.token' => 'test-token',
            'services.reniec.timeout' => 10,
        ]);

        $tienda = Tienda::factory()->create();
        $this->user = User::factory()->create(['tienda_id' => $tienda->id]);
    }

    public function test_consulta_dni_y_devuelve_nombre_completo(): void
    {
        Http::fake([
            'dniruc.apisperu.com/*' => Http::response([
                'dni' => '12345678',
                'nombres' => 'MARÍA ELENA',
                'apellidoPaterno' => 'QUISPE',
                'apellidoMaterno' => 'ROJAS',
                'codVerifica' => '1',
            ]),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/documento/consultar', ['numero' => '12345678']);

        $response->assertOk()
            ->assertJson([
                'tipo' => 'dni',
                'numero' => '12345678',
                'nombre' => 'MARÍA ELENA QUISPE ROJAS',
            ]);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/dni/12345678')
            && $request['token'] === 'test-token');
    }

    public function test_consulta_ruc_y_devuelve_razon_social_y_estado(): void
    {
        Http::fake([
            'dniruc.apisperu.com/*' => Http::response([
                'ruc' => '20123456789',
                'razonSocial' => 'DISTRIBUIDORA ANDINA S.A.C.',
                'direccion' => 'AV. LOS OLIVOS 123',
                'estado' => 'ACTIVO',
                'condicion' => 'HABIDO',
            ]),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/documento/consultar', ['numero' => '20123456789']);

        $response->assertOk()
            ->assertJson([
                'tipo' => 'ruc',
                'numero' => '20123456789',
                'nombre' => 'DISTRIBUIDORA ANDINA S.A.C.',
                'direccion' => 'AV. LOS OLIVOS 123',
                'estado' => 'ACTIVO',
                'condicion' => 'HABIDO',
            ]);
    }

    public function test_valida_longitud_del_documento(): void
    {
        Http::fake();

        $response = $this->actingAs($this->user)
            ->postJson('/documento/consultar', ['numero' => '123']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('numero');

        Http::assertNothingSent();
    }

    public function test_devuelve_error_del_proveedor(): void
    {
        Http::fake([
            'dniruc.apisperu.com/*' => Http::response([
                'success' => false,
                'message' => 'El DNI no existe.',
            ]),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson('/documento/consultar', ['numero' => '00000000']);

        $response->assertUnprocessable()
            ->assertJson(['message' => 'El DNI no existe.']);
    }

    public function test_cacha_consultas_repetidas(): void
    {
        Http::fake([
            'dniruc.apisperu.com/*' => Http::response([
                'dni' => '12345678',
                'nombres' => 'JUAN',
                'apellidoPaterno' => 'PÉREZ',
                'apellidoMaterno' => 'GÓMEZ',
            ]),
        ]);

        $this->actingAs($this->user)->postJson('/documento/consultar', ['numero' => '12345678'])->assertOk();
        $this->actingAs($this->user)->postJson('/documento/consultar', ['numero' => '12345678'])->assertOk();

        Http::assertSentCount(1);
    }

    public function test_invitado_no_puede_consultar(): void
    {
        $this->postJson('/documento/consultar', ['numero' => '12345678'])
            ->assertUnauthorized();
    }
}
