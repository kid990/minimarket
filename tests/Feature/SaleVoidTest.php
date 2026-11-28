<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleVoidTest extends TestCase
{
    use RefreshDatabase;

    private Tienda $tenant;

    private User $admin;

    private User $cashier;

    private Cliente $cliente;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tienda::factory()->create();
        $this->admin = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'role' => User::ROLE_ADMIN,
        ]);
        $this->cashier = User::factory()->create([
            'tienda_id' => $this->tenant->id,
            'role' => User::ROLE_CASHIER,
        ]);
        $this->cliente = Cliente::factory()->create([
            'tienda_id' => $this->tenant->id,
        ]);
        $this->producto = Producto::factory()->create([
            'tienda_id' => $this->tenant->id,
            'stock' => 8,
        ]);
    }

    private function saleWithItem(string $source, int $quantity = 2): Venta
    {
        $sale = Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create(['status' => 'paid', 'source' => $source]);

        $sale->detalles()->create([
            'product_id' => $this->producto->id,
            'quantity' => $quantity,
            'unit_price' => 100,
            'total' => 100 * $quantity,
        ]);

        return $sale;
    }

    public function test_cajero_no_puede_anular_ventas(): void
    {
        $sale = $this->saleWithItem('pos');

        $this->actingAs($this->cashier)
            ->delete("/ventas/{$sale->id}")
            ->assertForbidden();

        $this->assertSame('paid', $sale->refresh()->estado);
        $this->assertSame(8, $this->producto->refresh()->stock);
    }

    public function test_admin_anula_venta_del_pos_y_repone_stock(): void
    {
        $sale = $this->saleWithItem('pos', 2);

        $this->actingAs($this->admin)
            ->delete("/ventas/{$sale->id}")
            ->assertRedirect('/ventas');

        $this->assertSame('cancelled', $sale->refresh()->estado);
        $this->assertSame(10, $this->producto->refresh()->stock);
        $this->assertNotSoftDeleted('ventas', ['id' => $sale->id]);
    }

    public function test_admin_anula_venta_manual_sin_tocar_stock(): void
    {
        $sale = $this->saleWithItem('manual', 2);

        $this->actingAs($this->admin)
            ->delete("/ventas/{$sale->id}")
            ->assertRedirect('/ventas');

        $this->assertSame('cancelled', $sale->refresh()->estado);
        $this->assertSame(8, $this->producto->refresh()->stock);
    }

    public function test_una_venta_anulada_no_repone_stock_dos_veces(): void
    {
        $sale = $this->saleWithItem('pos', 2);

        $this->actingAs($this->admin)->delete("/ventas/{$sale->id}");
        $response = $this->actingAs($this->admin)->delete("/ventas/{$sale->id}");

        $response->assertRedirect('/ventas');
        $response->assertSessionHas('error');
        $this->assertSame(10, $this->producto->refresh()->stock);
    }
}
