<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\SesionCaja;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Tienda $tenant;

    private Cliente $cliente;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tienda::factory()->create();
        $this->user = User::factory()->create(['tienda_id' => $this->tenant->id]);
        $this->cliente = Cliente::factory()->create([
            'tienda_id' => $this->tenant->id,
            'numero_documento' => '12345678',
            'nombre' => 'Cliente POS',
        ]);
        $this->producto = Producto::factory()->create([
            'tienda_id' => $this->tenant->id,
            'precio' => 100,
            'stock' => 10,
            'activo' => true,
        ]);

        SesionCaja::create([
            'tienda_id' => $this->tenant->id,
            'abierta_por_id' => $this->user->id,
            'estado' => 'abierta',
            'monto_inicial' => 0,
            'abierta_en' => now(),
        ]);
    }

    /**
     * @param  array<int, array{product_id: int, quantity: int}>|null  $items
     * @return array<string, mixed>
     */
    private function payload(?array $items = null): array
    {
        return [
            'customer_document' => null,
            'customer_name' => null,
            'amount_paid' => 500,
            'items' => $items ?? [
                ['product_id' => $this->producto->id, 'quantity' => 2],
            ],
        ];
    }

    public function test_usuario_puede_ver_el_punto_de_venta(): void
    {
        $response = $this->actingAs($this->user)->get('/punto-de-venta');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('POS/Index')
            ->has('products', 1)
            ->has('igv_percentage'));
    }

    public function test_checkout_efectivo_calcula_vuelto(): void
    {
        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', array_merge($this->payload(), [
            'metodo_pago' => 'efectivo',
            'amount_paid' => 500,
        ]));

        $response->assertRedirect();
        $sale = Venta::firstOrFail();

        $this->assertEquals('efectivo', $sale->metodo_pago);
        $this->assertEquals(500, (float) $sale->monto_pagado);
        $this->assertEquals(300, (float) $sale->vuelto);
    }

    public function test_checkout_yape_registra_pago_exacto(): void
    {
        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', array_merge($this->payload(), [
            'metodo_pago' => 'yape',
            'amount_paid' => 500,
        ]));

        $response->assertRedirect();
        $sale = Venta::firstOrFail();

        $this->assertEquals('yape', $sale->metodo_pago);
        $this->assertEquals(200, (float) $sale->monto_pagado);
        $this->assertEquals(0, (float) $sale->vuelto);
    }

    public function test_checkout_crea_la_venta_y_descuenta_stock(): void
    {
        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload());

        $sale = Venta::firstOrFail();
        $response->assertRedirect(route('ventas.show', $sale));
        $this->assertEquals('paid', $sale->estado);
        $this->assertEquals($this->tenant->id, $sale->tienda_id);
        $this->assertEquals(1, $sale->detalles()->count());
        $this->assertEquals(8, $this->producto->fresh()->stock);
        $this->assertTrue($sale->cliente->es_generico);
    }

    public function test_checkout_calcula_los_totales(): void
    {
        $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload([
            ['product_id' => $this->producto->id, 'quantity' => 3],
        ]));

        $sale = Venta::firstOrFail();
        $this->assertEquals(254.24, (float) $sale->subtotal);
        $this->assertEquals(45.76, (float) $sale->igv);
        $this->assertEquals(300, (float) $sale->total);
    }

    public function test_checkout_genera_un_numero_de_factura_pos(): void
    {
        $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload());

        $this->assertStringStartsWith('POS-', Venta::firstOrFail()->numero_comprobante);
    }

    public function test_checkout_con_carrito_vacio(): void
    {
        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload([]));

        $response->assertSessionHasErrors('items');
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_checkout_con_documento_guarda_el_cliente(): void
    {
        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', array_merge($this->payload(), [
            'customer_document' => $this->cliente->numero_documento,
            'customer_name' => $this->cliente->nombre,
        ]));

        $sale = Venta::firstOrFail();
        $response->assertRedirect(route('ventas.show', $sale));
        $this->assertFalse($sale->cliente->es_generico);
        $this->assertEquals('12345678', $sale->cliente->numero_documento);
    }

    public function test_checkout_con_stock_insuficiente(): void
    {
        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload([
            ['product_id' => $this->producto->id, 'quantity' => 11],
        ]));

        $response->assertSessionHasErrors('items.0.quantity');
        $this->assertDatabaseCount('ventas', 0);
        $this->assertEquals(10, $this->producto->fresh()->stock);
    }

    public function test_no_puede_usar_producto_de_otro_tenant(): void
    {
        $otherProduct = Producto::factory()->create([
            'tienda_id' => Tienda::factory()->create()->id,
            'stock' => 5,
        ]);

        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload([
            ['product_id' => $otherProduct->id, 'quantity' => 1],
        ]));

        $response->assertSessionHasErrors('items.0.product_id');
    }

    public function test_mismo_documento_en_otra_tienda_crea_cliente_local(): void
    {
        $otherTenant = Tienda::factory()->create();
        Cliente::factory()->create([
            'tienda_id' => $otherTenant->id,
            'numero_documento' => '12345678',
        ]);

        $this->actingAs($this->user)->post('/punto-de-venta/checkout', array_merge($this->payload(), [
            'customer_document' => '12345678',
            'customer_name' => 'Otro cliente',
        ]));

        $sale = Venta::firstOrFail();
        $this->assertEquals($this->tenant->id, $sale->cliente->tienda_id);
    }

    public function test_invitado_no_puede_acceder_al_pos(): void
    {
        $this->get('/punto-de-venta')->assertRedirect(route('login'));
        $this->post('/punto-de-venta/checkout', $this->payload())->assertRedirect(route('login'));
    }
}
