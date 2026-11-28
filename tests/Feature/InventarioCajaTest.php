<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\SesionCaja;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventarioCajaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Tienda $tenant;

    private Categoria $categoria;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tienda::factory()->create();
        $this->user = User::factory()->create(['tienda_id' => $this->tenant->id]);
        $this->categoria = Categoria::factory()->for($this->tenant)->create();
        $this->producto = Producto::factory()
            ->for($this->tenant)
            ->for($this->categoria)
            ->create(['stock' => 10, 'precio' => 100, 'costo' => 60]);
    }

    public function test_entrada_manual_suma_stock_y_crea_movimiento(): void
    {
        $response = $this->actingAs($this->user)->post('/inventario/entrada', [
            'producto_id' => $this->producto->id,
            'cantidad' => 5,
            'motivo' => 'Conteo físico',
        ]);

        $response->assertRedirect();
        $this->assertEquals(15, $this->producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_inventario', [
            'producto_id' => $this->producto->id,
            'tipo' => 'entrada_manual',
            'direccion' => 'entrada',
            'cantidad' => 5,
        ]);
    }

    public function test_salida_manual_resta_stock_y_crea_movimiento(): void
    {
        $response = $this->actingAs($this->user)->post('/inventario/salida', [
            'producto_id' => $this->producto->id,
            'cantidad' => 3,
            'motivo' => 'Merma',
        ]);

        $response->assertRedirect();
        $this->assertEquals(7, $this->producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_inventario', [
            'producto_id' => $this->producto->id,
            'tipo' => 'salida_manual',
            'direccion' => 'salida',
            'cantidad' => 3,
        ]);
    }

    public function test_no_permite_stock_negativo(): void
    {
        $response = $this->actingAs($this->user)->post('/inventario/salida', [
            'producto_id' => $this->producto->id,
            'cantidad' => 20,
            'motivo' => 'Error',
        ]);

        $response->assertSessionHasErrors('stock');
        $this->assertEquals(10, $this->producto->fresh()->stock);
    }

    public function test_compra_recibida_suma_stock_y_movimiento(): void
    {
        $proveedor = Proveedor::factory()->for($this->tenant)->create();

        $response = $this->actingAs($this->user)->post('/compras', [
            'supplier_id' => $proveedor->id,
            'purchase_order_number' => 'OC-TEST-001',
            'status' => 'received',
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $this->producto->id,
                    'quantity' => 20,
                    'unit_price' => 60,
                    'received_quantity' => 20,
                ],
            ],
        ]);

        $response->assertRedirect('/compras');
        $this->assertEquals(30, $this->producto->fresh()->stock);
        $this->assertDatabaseHas('movimientos_inventario', [
            'producto_id' => $this->producto->id,
            'tipo' => 'entrada_compra',
            'cantidad' => 20,
        ]);
        $this->assertDatabaseHas('compras', [
            'numero_orden' => 'OC-TEST-001',
            'inventario_procesado' => true,
        ]);
    }

    public function test_abrir_y_cerrar_caja_calcula_diferencia(): void
    {
        $cajero = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'rol' => 'cajero',
        ]);

        $this->actingAs($cajero)->post('/caja/abrir', [
            'monto_inicial' => 50,
        ])->assertRedirect('/caja');

        $sesion = SesionCaja::firstOrFail();
        $cliente = Cliente::factory()->for($this->tenant)->create();

        Venta::factory()
            ->for($this->tenant)
            ->for($cliente)
            ->create([
                'sesion_caja_id' => $sesion->id,
                'metodo_pago' => 'efectivo',
                'estado' => 'paid',
                'total' => 100,
                'subtotal' => 84.75,
                'igv' => 15.25,
            ]);

        $this->actingAs($cajero)->post('/caja/cerrar', [
            'monto_contado' => 160,
        ])->assertRedirect('/caja');

        $sesion->refresh();

        $this->assertEquals('cerrada', $sesion->estado);
        $this->assertEquals(150, (float) $sesion->monto_esperado_efectivo);
        $this->assertEquals(160, (float) $sesion->monto_contado);
        $this->assertEquals(10, (float) $sesion->diferencia);
    }

    public function test_admin_no_puede_abrir_caja(): void
    {
        $this->actingAs($this->user)->post('/caja/abrir', [
            'monto_inicial' => 50,
        ])
            ->assertRedirect('/caja')
            ->assertSessionHas('error');

        $this->assertDatabaseCount('sesiones_caja', 0);

        $this->actingAs($this->user)->get('/caja')
            ->assertInertia(fn ($page) => $page
                ->component('Caja/Admin')
                ->has('abiertas', 0)
                ->has('historial', 0));
    }

    public function test_superadmin_no_puede_acceder_a_caja(): void
    {
        $superadmin = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'rol' => 'superadmin',
        ]);

        $this->actingAs($superadmin)->get('/caja')->assertForbidden();
    }

    public function test_cada_cajero_abre_su_propia_caja_y_el_pos_usa_la_suya(): void
    {
        $cajeroUno = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'rol' => 'cajero',
        ]);

        $cajeroDos = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'rol' => 'cajero',
        ]);

        $this->actingAs($cajeroUno)->post('/caja/abrir', [
            'monto_inicial' => 50,
        ])->assertRedirect('/caja');

        $this->actingAs($cajeroDos)->post('/caja/abrir', [
            'monto_inicial' => 30,
        ])->assertRedirect('/caja');

        $this->assertDatabaseCount('sesiones_caja', 2);

        $sesionUno = SesionCaja::where('abierta_por_id', $cajeroUno->id)->firstOrFail();
        $sesionDos = SesionCaja::where('abierta_por_id', $cajeroDos->id)->firstOrFail();

        $this->actingAs($cajeroDos)->post('/punto-de-venta/checkout', [
            'customer_document' => null,
            'customer_name' => null,
            'metodo_pago' => 'efectivo',
            'amount_paid' => 100,
            'document_type' => 'none',
            'items' => [
                ['product_id' => $this->producto->id, 'quantity' => 1],
            ],
        ])->assertRedirect();

        $venta = Venta::firstOrFail();
        $this->assertEquals($sesionDos->id, $venta->sesion_caja_id);

        $this->actingAs($this->user)
            ->get('/caja')
            ->assertInertia(fn ($page) => $page
                ->component('Caja/Admin')
                ->has('abiertas', 2));

        $this->actingAs($cajeroUno)->post('/caja/cerrar', [
            'monto_contado' => 50,
        ])->assertRedirect('/caja');

        $this->assertEquals('cerrada', $sesionUno->fresh()->estado);
        $this->assertEquals('abierta', $sesionDos->fresh()->estado);
    }

    public function test_pos_requiere_caja_abierta(): void
    {
        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', [
            'customer_document' => null,
            'customer_name' => null,
            'metodo_pago' => 'efectivo',
            'amount_paid' => 100,
            'document_type' => 'none',
            'items' => [
                ['product_id' => $this->producto->id, 'quantity' => 1],
            ],
        ]);

        $response->assertSessionHasErrors('caja');
        $this->assertDatabaseCount('ventas', 0);
        $this->assertEquals(10, $this->producto->fresh()->stock);
    }
}
