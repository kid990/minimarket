<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Devolucion;
use App\Models\Producto;
use App\Models\SesionCaja;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnTest extends TestCase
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
        $this->cliente = Cliente::factory()->create(['tienda_id' => $this->tenant->id]);
        $this->producto = Producto::factory()->create([
            'tienda_id' => $this->tenant->id,
            'price' => 100,
            'stock' => 10,
        ]);
    }

    private function createSale(int $quantity = 5): Venta
    {
        $sale = Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create(['status' => 'paid']);

        $sale->detalles()->create([
            'product_id' => $this->producto->id,
            'quantity' => $quantity,
            'unit_price' => 100,
            'total' => $quantity * 100,
        ]);

        $sale->calcularTotales();

        return $sale;
    }

    /**
     * @param  array<int, array{product_id: int, quantity: int}>|null  $items
     * @return array<string, mixed>
     */
    private function payload(Venta $sale, ?array $items = null): array
    {
        return [
            'sale_id' => $sale->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Producto defectuoso',
            'items' => $items ?? [
                ['product_id' => $this->producto->id, 'quantity' => 2],
            ],
        ];
    }

    public function test_usuario_puede_ver_sus_devoluciones(): void
    {
        Devolucion::factory(3)
            ->for($this->tenant)
            ->for($this->createSale())
            ->create();

        $response = $this->actingAs($this->user)->get('/devoluciones');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Returns/Index')
            ->has('returns.data', 3));
    }

    public function test_usuario_no_puede_ver_devoluciones_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCustomer = Cliente::factory()->create(['tienda_id' => $otherTenant->id]);
        $otherSale = Venta::factory()
            ->for($otherTenant)
            ->for($otherCustomer)
            ->create();
        Devolucion::factory(2)
            ->for($otherTenant)
            ->for($otherSale)
            ->create();

        $response = $this->actingAs($this->user)->get('/devoluciones');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->has('returns.data', 0));
    }

    public function test_usuario_puede_ver_formulario_de_devolucion(): void
    {
        $this->createSale();

        $response = $this->actingAs($this->user)->get('/devoluciones/create');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Returns/Create')
            ->has('sales', 1));
    }

    public function test_formulario_solo_muestra_ventas_pagadas(): void
    {
        $sale = $this->createSale();
        $sale->update(['estado' => 'cancelled']);

        $response = $this->actingAs($this->user)->get('/devoluciones/create');

        $response->assertInertia(fn ($page) => $page
            ->component('Returns/Create')
            ->has('sales', 0));
    }

    public function test_fecha_de_devolucion_no_puede_ser_anterior_a_la_venta(): void
    {
        $sale = $this->createSale();
        $sale->update(['fecha_emision' => now()->subDays(3)->toDateString()]);

        $response = $this->actingAs($this->user)->post('/devoluciones', array_merge(
            $this->payload($sale),
            ['return_date' => now()->subDays(5)->toDateString()],
        ));

        $response->assertSessionHasErrors('return_date');
        $this->assertDatabaseCount('devoluciones', 0);
    }

    public function test_reembolso_efectivo_requiere_caja_abierta(): void
    {
        $sale = $this->createSale();

        $response = $this->actingAs($this->user)->post('/devoluciones', array_merge(
            $this->payload($sale),
            ['metodo_reembolso' => 'efectivo'],
        ));

        $response->assertSessionHasErrors('metodo_reembolso');
        $this->assertDatabaseCount('devoluciones', 0);
    }

    public function test_reembolso_efectivo_se_asocia_a_la_caja_del_cajero(): void
    {
        $cajero = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'rol' => 'cajero',
        ]);

        $sesion = SesionCaja::create([
            'tienda_id' => $this->tenant->id,
            'abierta_por_id' => $cajero->id,
            'estado' => 'abierta',
            'monto_inicial' => 0,
            'abierta_en' => now(),
        ]);

        $sale = $this->createSale();

        $this->actingAs($cajero)->post('/devoluciones', array_merge(
            $this->payload($sale),
            ['metodo_reembolso' => 'efectivo'],
        ))->assertRedirect('/devoluciones');

        $return = Devolucion::firstOrFail();

        $this->assertEquals($sesion->id, $return->sesion_caja_id);
    }

    public function test_usuario_puede_registrar_devolucion_y_repone_stock(): void
    {
        $sale = $this->createSale();

        $response = $this->actingAs($this->user)->post('/devoluciones', $this->payload($sale));

        $response->assertRedirect('/devoluciones');
        $this->assertDatabaseHas('devoluciones', [
            'venta_id' => $sale->id,
            'tienda_id' => $this->tenant->id,
        ]);
        $this->assertEquals(12, $this->producto->fresh()->stock);

        $return = Devolucion::firstOrFail();
        $this->assertEquals(1, $return->detalles()->count());
        $this->assertEquals(200, (float) $return->total);
    }

    public function test_devolucion_sin_reingreso_no_sube_stock(): void
    {
        $sale = $this->createSale();

        $this->actingAs($this->user)->post('/devoluciones', array_merge($this->payload($sale), [
            'reingresa_stock' => false,
            'metodo_reembolso' => 'yape',
        ]))->assertRedirect('/devoluciones');

        $this->assertEquals(10, $this->producto->fresh()->stock);
        $this->assertDatabaseHas('devoluciones', [
            'venta_id' => $sale->id,
            'reingresa_stock' => false,
            'metodo_reembolso' => 'yape',
        ]);
    }

    public function test_devolucion_usa_el_precio_de_la_venta(): void
    {
        $sale = $this->createSale();

        $this->producto->update(['price' => 999]);

        $this->actingAs($this->user)->post('/devoluciones', $this->payload($sale));

        $return = Devolucion::firstOrFail();
        $this->assertEquals(100, (float) $return->detalles()->first()->precio_unitario);
        $this->assertEquals(200, (float) $return->total);
    }

    public function test_no_puede_devolver_mas_de_lo_vendido(): void
    {
        $sale = $this->createSale(2);

        $response = $this->actingAs($this->user)->post('/devoluciones', $this->payload($sale, [
            ['product_id' => $this->producto->id, 'quantity' => 3],
        ]));

        $response->assertSessionHasErrors('items.0.quantity');
        $this->assertDatabaseCount('devoluciones', 0);
        $this->assertEquals(10, $this->producto->fresh()->stock);
    }

    public function test_no_puede_devolver_producto_que_no_esta_en_la_venta(): void
    {
        $sale = $this->createSale();
        $otherProduct = Producto::factory()->create(['tienda_id' => $this->tenant->id]);

        $response = $this->actingAs($this->user)->post('/devoluciones', $this->payload($sale, [
            ['product_id' => $otherProduct->id, 'quantity' => 1],
        ]));

        $response->assertSessionHasErrors('items.0.product_id');
    }

    public function test_no_puede_devolver_mas_de_lo_pendiente_de_devolver(): void
    {
        $sale = $this->createSale(5);

        $this->actingAs($this->user)->post('/devoluciones', $this->payload($sale, [
            ['product_id' => $this->producto->id, 'quantity' => 3],
        ]));

        $response = $this->actingAs($this->user)->post('/devoluciones', $this->payload($sale, [
            ['product_id' => $this->producto->id, 'quantity' => 3],
        ]));

        $response->assertSessionHasErrors('items.0.quantity');
        $this->assertEquals(1, Devolucion::count());
    }

    public function test_validacion_devolucion_sin_items(): void
    {
        $sale = $this->createSale();

        $response = $this->actingAs($this->user)->post('/devoluciones', $this->payload($sale, []));

        $response->assertSessionHasErrors('items');
    }

    public function test_validacion_devolucion_sin_fecha(): void
    {
        $sale = $this->createSale();

        $data = array_merge($this->payload($sale), ['return_date' => '']);

        $response = $this->actingAs($this->user)->post('/devoluciones', $data);

        $response->assertSessionHasErrors('return_date');
    }

    public function test_no_puede_devolver_una_venta_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCustomer = Cliente::factory()->create(['tienda_id' => $otherTenant->id]);
        $otherSale = Venta::factory()
            ->for($otherTenant)
            ->for($otherCustomer)
            ->create();

        $response = $this->actingAs($this->user)->post('/devoluciones', [
            'sale_id' => $otherSale->id,
            'return_date' => now()->toDateString(),
            'items' => [['product_id' => $this->producto->id, 'quantity' => 1]],
        ]);

        $response->assertSessionHasErrors('sale_id');
        $this->assertDatabaseCount('devoluciones', 0);
    }

    public function test_cada_devolucion_genera_un_numero_unico(): void
    {
        $sale = $this->createSale(5);

        $this->actingAs($this->user)->post('/devoluciones', $this->payload($sale));
        $this->actingAs($this->user)->post('/devoluciones', $this->payload($sale));

        $numbers = Devolucion::pluck('numero_devolucion');
        $this->assertCount(2, $numbers);
        $this->assertCount(2, $numbers->unique());
    }

    public function test_invitado_no_puede_ver_devoluciones(): void
    {
        $response = $this->get('/devoluciones');

        $response->assertRedirect(route('login'));
    }
}
