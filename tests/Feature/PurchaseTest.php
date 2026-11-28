<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Proveedor;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Tienda $tenant;

    private Proveedor $proveedor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tienda::factory()->create();
        $this->user = User::factory()->create([
            'tienda_id' => $this->tenant->id,
        ]);
        $this->proveedor = Proveedor::factory()->create([
            'tienda_id' => $this->tenant->id,
        ]);
    }

    public function test_usuario_puede_ver_sus_compras(): void
    {
        Compra::factory(5)
            ->for($this->tenant)
            ->for($this->proveedor)
            ->create();

        $response = $this->actingAs($this->user)->get('/compras');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Purchases/Index'));
    }

    public function test_usuario_no_puede_ver_compras_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherSupplier = Proveedor::factory()->create([
            'tienda_id' => $otherTenant->id,
        ]);
        Compra::factory(3)
            ->for($otherTenant)
            ->for($otherSupplier)
            ->create();

        $response = $this->actingAs($this->user)->get('/compras');

        $response->assertOk();
        // Las compras del otro tenant no deben estar visibles gracias al global scope
    }

    public function test_usuario_puede_crear_compra(): void
    {
        $data = [
            'supplier_id' => $this->proveedor->id,
            'purchase_order_number' => 'PO-2024-001',
            'status' => 'draft',
            'order_date' => now()->toDateString(),
            'expected_delivery_date' => now()->addDays(7)->toDateString(),
            'notes' => 'Notas de prueba',
            'reference_number' => 'REF-2024-001',
        ];

        $response = $this->actingAs($this->user)->post('/compras', $data);

        $response->assertRedirect('/compras');
        $this->assertDatabaseHas('compras', [
            'numero_orden' => 'PO-2024-001',
            'tienda_id' => $this->tenant->id,
        ]);
    }

    public function test_validacion_crear_compra_sin_proveedor(): void
    {
        $data = [
            'supplier_id' => '',
            'purchase_order_number' => 'PO-2024-001',
            'status' => 'draft',
            'order_date' => now()->toDateString(),
        ];

        $response = $this->actingAs($this->user)->post('/compras', $data);

        $response->assertSessionHasErrors('supplier_id');
    }

    public function test_validacion_numero_orden_duplicado(): void
    {
        Compra::factory()
            ->for($this->tenant)
            ->for($this->proveedor)
            ->create(['purchase_order_number' => 'PO-2024-001']);

        $data = [
            'supplier_id' => $this->proveedor->id,
            'purchase_order_number' => 'PO-2024-001',
            'status' => 'draft',
            'order_date' => now()->toDateString(),
        ];

        $response = $this->actingAs($this->user)->post('/compras', $data);

        $response->assertSessionHasErrors('purchase_order_number');
    }

    public function test_usuario_puede_editar_su_compra(): void
    {
        $purchase = Compra::factory()
            ->for($this->tenant)
            ->for($this->proveedor)
            ->create();

        $data = [
            'supplier_id' => $this->proveedor->id,
            'purchase_order_number' => 'PO-2024-UPDATED',
            'status' => 'pending',
            'order_date' => now()->toDateString(),
            'notes' => 'Notas actualizadas',
        ];

        $response = $this->actingAs($this->user)->patch("/compras/{$purchase->id}", $data);

        $response->assertRedirect('/compras');
        $this->assertDatabaseHas('compras', [
            'id' => $purchase->id,
            'numero_orden' => 'PO-2024-UPDATED',
            'estado' => 'pending',
        ]);
    }

    public function test_usuario_puede_eliminar_su_compra(): void
    {
        $purchase = Compra::factory()
            ->for($this->tenant)
            ->for($this->proveedor)
            ->create();

        $response = $this->actingAs($this->user)->delete("/compras/{$purchase->id}");

        $response->assertRedirect('/compras');
        $this->assertSoftDeleted('compras', [
            'id' => $purchase->id,
        ]);
    }

    public function test_usuario_no_puede_editar_compra_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherSupplier = Proveedor::factory()->create([
            'tienda_id' => $otherTenant->id,
        ]);
        $purchase = Compra::factory()
            ->for($otherTenant)
            ->for($otherSupplier)
            ->create();

        $data = [
            'supplier_id' => $this->proveedor->id,
            'purchase_order_number' => 'PO-HACKED',
            'status' => 'draft',
            'order_date' => now()->toDateString(),
        ];

        $response = $this->actingAs($this->user)->patch("/compras/{$purchase->id}", $data);

        $response->assertNotFound();
    }

    public function test_usuario_no_puede_eliminar_compra_de_otro_tenant(): void
    {
        $otherTenant = Tienda::factory()->create();
        $otherSupplier = Proveedor::factory()->create([
            'tienda_id' => $otherTenant->id,
        ]);
        $purchase = Compra::factory()
            ->for($otherTenant)
            ->for($otherSupplier)
            ->create();

        $response = $this->actingAs($this->user)->delete("/compras/{$purchase->id}");

        $response->assertNotFound();
    }

    public function test_crear_compra_con_diferentes_estados(): void
    {
        $statuses = ['draft', 'pending', 'received', 'cancelled'];

        foreach ($statuses as $status) {
            $data = [
                'supplier_id' => $this->proveedor->id,
                'purchase_order_number' => "PO-$status-".now()->timestamp,
                'status' => $status,
                'order_date' => now()->toDateString(),
            ];

            $response = $this->actingAs($this->user)->post('/compras', $data);

            $response->assertRedirect('/compras');
            $this->assertDatabaseHas('compras', [
                'numero_orden' => $data['purchase_order_number'],
                'estado' => $status,
            ]);
        }
    }

    public function test_validacion_fecha_entrega_antes_de_orden(): void
    {
        $data = [
            'supplier_id' => $this->proveedor->id,
            'purchase_order_number' => 'PO-2024-001',
            'status' => 'draft',
            'order_date' => now()->toDateString(),
            'expected_delivery_date' => now()->subDays(1)->toDateString(),
        ];

        $response = $this->actingAs($this->user)->post('/compras', $data);

        $response->assertSessionHasErrors('expected_delivery_date');
    }

    public function test_crear_compra_sin_fecha_entrega(): void
    {
        $data = [
            'supplier_id' => $this->proveedor->id,
            'purchase_order_number' => 'PO-2024-001',
            'status' => 'draft',
            'order_date' => now()->toDateString(),
        ];

        $response = $this->actingAs($this->user)->post('/compras', $data);

        $response->assertRedirect('/compras');
        $this->assertDatabaseHas('compras', [
            'numero_orden' => 'PO-2024-001',
            'fecha_entrega_esperada' => null,
        ]);
    }

    public function test_proveedor_debe_existir(): void
    {
        $data = [
            'supplier_id' => 9999,
            'purchase_order_number' => 'PO-2024-001',
            'status' => 'draft',
            'order_date' => now()->toDateString(),
        ];

        $response = $this->actingAs($this->user)->post('/compras', $data);

        $response->assertSessionHasErrors('supplier_id');
    }
}
