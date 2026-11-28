<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleTest extends TestCase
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
        $this->user = User::factory()->create([
            'tienda_id' => $this->tenant->id,
        ]);
        $this->cliente = Cliente::factory()->create([
            'tienda_id' => $this->tenant->id,
            'numero_documento' => '12345678',
            'nombre' => 'Cliente de prueba',
        ]);
        $this->producto = Producto::factory()->create([
            'tienda_id' => $this->tenant->id,
            'precio' => 100,
        ]);
    }

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     * @return array<string, mixed>
     */
    private function salePayload(array $items = [], array $overrides = []): array
    {
        return array_merge([
            'customer_document' => $this->cliente->numero_documento,
            'customer_name' => $this->cliente->nombre,
            'invoice_number' => 'INV-2024-001',
            'status' => 'draft',
            'invoice_date' => now()->toDateString(),
            'items' => $items ?: [
                ['product_id' => $this->producto->id, 'quantity' => 2],
            ],
        ], $overrides);
    }

    public function test_usuario_puede_ver_sus_ventas(): void
    {
        Venta::factory(5)
            ->for($this->tenant)
            ->for($this->cliente)
            ->create();

        $response = $this->actingAs($this->user)->get('/ventas');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Sales/Index')
            ->has('sales.data', 5));
    }

    public function test_index_incluye_imagenes_de_los_productos(): void
    {
        $this->producto->update([
            'ruta_imagen' => 'products/tenant_1/test.webp',
            'ruta_miniatura' => 'products/tenant_1/test_thumb.webp',
        ]);

        $sale = Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create(['estado' => 'paid']);

        $sale->detalles()->create([
            'producto_id' => $this->producto->id,
            'cantidad' => 1,
            'precio_unitario' => 100,
            'total' => 100,
        ]);

        $response = $this->actingAs($this->user)->get('/ventas');

        $response->assertInertia(fn ($page) => $page
            ->component('Sales/Index')
            ->has('sales.data', 1)
            ->has('sales.data.0.product_images', 1)
            ->where('sales.data.0.product_images.0.name', $this->producto->nombre)
            ->where('sales.data.0.items_count', 1));
    }

    public function test_usuario_no_puede_ver_ventas_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCustomer = Cliente::factory()->create([
            'tienda_id' => $otherTenant->id,
        ]);
        Venta::factory(3)
            ->for($otherTenant)
            ->for($otherCustomer)
            ->create();

        $response = $this->actingAs($this->user)->get('/ventas');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->has('sales.data', 0));
    }

    public function test_usuario_puede_ver_detalle_de_su_venta(): void
    {
        $sale = Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create();

        $response = $this->actingAs($this->user)->get("/ventas/{$sale->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Sales/Show'));
    }

    public function test_usuario_no_puede_ver_detalle_de_venta_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCustomer = Cliente::factory()->create([
            'tienda_id' => $otherTenant->id,
        ]);
        $sale = Venta::factory()
            ->for($otherTenant)
            ->for($otherCustomer)
            ->create();

        $response = $this->actingAs($this->user)->get("/ventas/{$sale->id}");

        $response->assertNotFound();
    }

    public function test_usuario_puede_crear_venta(): void
    {
        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload());

        $response->assertRedirect('/ventas');
        $this->assertDatabaseHas('ventas', [
            'numero_comprobante' => 'INV-2024-001',
            'tienda_id' => $this->tenant->id,
        ]);
        $this->assertDatabaseHas('detalle_ventas', [
            'producto_id' => $this->producto->id,
            'cantidad' => 2,
        ]);
    }

    public function test_crear_venta_sin_documento_usa_consumidor_final(): void
    {
        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload([], [
            'customer_document' => null,
            'customer_name' => null,
        ]));

        $response->assertRedirect('/ventas');

        $sale = Venta::where('numero_comprobante', 'INV-2024-001')->firstOrFail();
        $this->assertTrue($sale->cliente->es_generico);
    }

    public function test_crear_venta_calcula_totales_desde_los_items(): void
    {
        $secondProduct = Producto::factory()->create([
            'tienda_id' => $this->tenant->id,
            'precio' => 50,
        ]);

        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload([
            ['product_id' => $this->producto->id, 'quantity' => 2],
            ['product_id' => $secondProduct->id, 'quantity' => 3],
        ]));

        $response->assertRedirect('/ventas');

        // Total final = (2 * 100) + (3 * 50) = 350; IGV incluido = 53.39
        $sale = Venta::where('numero_comprobante', 'INV-2024-001')->firstOrFail();
        $this->assertEquals(296.61, (float) $sale->subtotal);
        $this->assertEquals(53.39, (float) $sale->igv);
        $this->assertEquals(350, (float) $sale->total);
    }

    public function test_validacion_crear_venta_sin_items(): void
    {
        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload([], [
            'items' => [],
        ]));

        $response->assertSessionHasErrors('items');
    }

    public function test_validacion_cantidad_menor_a_uno(): void
    {
        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload([
            ['product_id' => $this->producto->id, 'quantity' => 0],
        ]));

        $response->assertSessionHasErrors('items.0.quantity');
    }

    public function test_reutiliza_cliente_por_documento_en_la_misma_tienda(): void
    {
        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload([], [
            'customer_document' => $this->cliente->numero_documento,
            'customer_name' => $this->cliente->nombre,
        ]));

        $response->assertRedirect('/ventas');
        $this->assertEquals(1, Cliente::where('numero_documento', '12345678')->count());
    }

    public function test_mismo_documento_en_otra_tienda_crea_cliente_local(): void
    {
        $otherTenant = Tienda::factory()->create();
        Cliente::factory()->create([
            'tienda_id' => $otherTenant->id,
            'numero_documento' => '12345678',
        ]);

        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload([], [
            'customer_document' => '12345678',
        ]));

        $response->assertRedirect('/ventas');
        $this->assertEquals(2, Cliente::withoutGlobalScopes()->where('numero_documento', '12345678')->count());
    }

    public function test_no_puede_usar_producto_de_otro_tenant(): void
    {
        $otherProduct = Producto::factory()->create([
            'tienda_id' => Tienda::factory()->create()->id,
        ]);

        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload([
            ['product_id' => $otherProduct->id, 'quantity' => 1],
        ]));

        $response->assertSessionHasErrors('items.0.product_id');
    }

    public function test_validacion_numero_factura_duplicado_en_el_tenant(): void
    {
        Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create(['numero_comprobante' => 'INV-2024-001']);

        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload());

        $response->assertSessionHasErrors('invoice_number');
    }

    public function test_mismo_numero_de_factura_permitido_en_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCustomer = Cliente::factory()->create([
            'tienda_id' => $otherTenant->id,
        ]);
        Venta::factory()
            ->for($otherTenant)
            ->for($otherCustomer)
            ->create(['numero_comprobante' => 'INV-2024-001']);

        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload());

        $response->assertRedirect('/ventas');
        $this->assertDatabaseHas('ventas', [
            'numero_comprobante' => 'INV-2024-001',
            'tienda_id' => $this->tenant->id,
        ]);
    }

    public function test_usuario_puede_editar_su_venta(): void
    {
        $sale = Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create();
        $sale->detalles()->create([
            'producto_id' => $this->producto->id,
            'cantidad' => 1,
            'precio_unitario' => 100,
            'total' => 100,
        ]);
        $sale->calcularTotales();

        $response = $this->actingAs($this->user)->patch("/ventas/{$sale->id}", $this->salePayload([
            ['product_id' => $this->producto->id, 'quantity' => 5],
        ], [
            'invoice_number' => $sale->numero_comprobante,
            'status' => 'paid',
        ]));

        $response->assertRedirect('/ventas');
        $sale->refresh();
        $this->assertEquals('paid', $sale->estado);
        $this->assertEquals(1, $sale->detalles()->count());
        $this->assertEquals(5, $sale->detalles()->first()->cantidad);
        $this->assertEquals(500, (float) $sale->total);
    }

    public function test_admin_puede_anular_su_venta(): void
    {
        $sale = Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create();

        $response = $this->actingAs($this->user)->delete("/ventas/{$sale->id}");

        $response->assertRedirect('/ventas');
        $this->assertDatabaseHas('ventas', [
            'id' => $sale->id,
            'estado' => 'cancelled',
        ]);
        $this->assertNotSoftDeleted('ventas', ['id' => $sale->id]);
    }

    public function test_usuario_no_puede_editar_venta_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCustomer = Cliente::factory()->create([
            'tienda_id' => $otherTenant->id,
        ]);
        $sale = Venta::factory()
            ->for($otherTenant)
            ->for($otherCustomer)
            ->create();

        $response = $this->actingAs($this->user)->patch("/ventas/{$sale->id}", $this->salePayload([], [
            'invoice_number' => 'INV-HACKED',
        ]));

        $response->assertNotFound();
    }

    public function test_usuario_no_puede_eliminar_venta_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherCustomer = Cliente::factory()->create([
            'tienda_id' => $otherTenant->id,
        ]);
        $sale = Venta::factory()
            ->for($otherTenant)
            ->for($otherCustomer)
            ->create();

        $response = $this->actingAs($this->user)->delete("/ventas/{$sale->id}");

        $response->assertNotFound();
    }

    public function test_validacion_estado_invalido(): void
    {
        $response = $this->actingAs($this->user)->post('/ventas', $this->salePayload([], [
            'status' => 'inventado',
        ]));

        $response->assertSessionHasErrors('status');
    }
}
