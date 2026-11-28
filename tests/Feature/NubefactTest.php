<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\SesionCaja;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NubefactTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Tienda $tenant;

    private Cliente $cliente;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'nubefact.enabled' => true,
            'nubefact.ruta' => 'https://api.nubefact.com/api/v1/test-ruta',
            'nubefact.token' => 'test-token',
            'nubefact.igv_percentage' => 18,
            'nubefact.series.factura' => 'F001',
            'nubefact.series.boleta' => 'B001',
            'nubefact.boleta_document_required_from' => 700,
        ]);

        $this->tenant = Tienda::factory()->create();
        $this->user = User::factory()->create(['tienda_id' => $this->tenant->id]);
        $this->cliente = Cliente::factory()->create([
            'tienda_id' => $this->tenant->id,
            'numero_documento' => '12345678',
            'nombre' => 'Cliente Nubefact',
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
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_document' => $this->cliente->numero_documento,
            'customer_name' => $this->cliente->nombre,
            'amount_paid' => 500,
            'document_type' => 'boleta',
            'items' => [
                ['product_id' => $this->producto->id, 'quantity' => 1],
            ],
        ], $overrides);
    }

    private function fakeAcceptedResponse(): void
    {
        Http::fake([
            'api.nubefact.com/*' => Http::response([
                'aceptada_por_sunat' => true,
                'sunat_responsecode' => '0',
                'sunat_description' => 'Aceptada por SUNAT',
                'enlace_del_pdf' => 'https://example.com/pdf',
                'enlace_del_xml' => 'https://example.com/xml',
                'enlace_del_cdr' => 'https://example.com/cdr',
                'codigo_hash' => 'abc123',
            ], 200),
        ]);
    }

    public function test_pos_emite_boleta_electronica(): void
    {
        $this->fakeAcceptedResponse();

        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload());

        $venta = Venta::firstOrFail();
        $response->assertRedirect(route('ventas.show', $venta));

        $this->assertEquals('boleta', $venta->tipo_comprobante);
        $this->assertEquals('B001', $venta->serie);
        $this->assertEquals(1, $venta->numero);
        $this->assertEquals('accepted', $venta->estado_sunat);
        $this->assertEquals('https://example.com/pdf', $venta->pdf_url);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.nubefact.com/api/v1/test-ruta'
                && $request->hasHeader('Authorization', 'Token token="test-token"')
                && $request['operacion'] === 'generar_comprobante'
                && $request['tipo_de_comprobante'] === 2
                && $request['serie'] === 'B001'
                && $request['numero'] === 1
                && $request['cliente_tipo_de_documento'] === 1
                && $request['cliente_numero_de_documento'] === '12345678'
                && $request['total_gravada'] === 84.75
                && $request['total_igv'] === 15.25
                && $request['total'] === 100.0;
        });
    }

    public function test_factura_requiere_ruc_del_cliente(): void
    {
        Http::fake();

        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload([
            'document_type' => 'factura',
            'customer_document' => '12345678',
            'customer_name' => $this->cliente->nombre,
        ]));

        $response->assertSessionHasErrors('customer_document');
        $this->assertDatabaseCount('ventas', 0);
        Http::assertNothingSent();
    }

    public function test_boleta_sin_documento_usa_documento_generico(): void
    {
        $this->fakeAcceptedResponse();

        $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload([
            'customer_document' => null,
            'customer_name' => null,
        ]));

        Http::assertSent(function ($request) {
            return $request['cliente_tipo_de_documento'] === '-'
                && $request['cliente_numero_de_documento'] === '-';
        });
    }

    public function test_pos_sin_comprobante_no_emite(): void
    {
        Http::fake();

        $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload([
            'document_type' => 'none',
        ]));

        $venta = Venta::firstOrFail();
        $this->assertNull($venta->tipo_comprobante);
        $this->assertNull($venta->numero);
        Http::assertNothingSent();
    }

    public function test_correlativo_es_secuencial_por_serie(): void
    {
        $this->fakeAcceptedResponse();

        $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload());
        $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload());

        $this->assertEquals([1, 2], Venta::orderBy('id')->pluck('numero')->all());
    }

    public function test_crear_venta_pagada_emite_comprobante(): void
    {
        $this->fakeAcceptedResponse();

        $response = $this->actingAs($this->user)->post('/ventas', [
            'customer_document' => $this->cliente->numero_documento,
            'customer_name' => $this->cliente->nombre,
            'invoice_number' => 'INV-2024-100',
            'status' => 'paid',
            'document_type' => 'boleta',
            'invoice_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $this->producto->id, 'quantity' => 1],
            ],
        ]);

        $response->assertRedirect('/ventas');

        $venta = Venta::firstOrFail();
        $this->assertEquals('boleta', $venta->tipo_comprobante);
        $this->assertEquals('accepted', $venta->estado_sunat);
    }

    public function test_ruta_manual_reintenta_emitir_comprobante(): void
    {
        $venta = Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create([
                'tipo_comprobante' => 'boleta',
                'serie' => 'B001',
                'numero' => 7,
                'estado_sunat' => 'pending',
                'estado' => 'paid',
            ]);

        $venta->detalles()->create([
            'producto_id' => $this->producto->id,
            'cantidad' => 1,
            'precio_unitario' => 100,
            'total' => 100,
        ]);
        $venta->calcularTotales();

        $this->fakeAcceptedResponse();

        $response = $this->actingAs($this->user)->post("/ventas/{$venta->id}/emit");

        $response->assertRedirect();
        $venta->refresh();

        $this->assertEquals('accepted', $venta->estado_sunat);
        $this->assertEquals(7, $venta->numero);
        $this->assertEquals('https://example.com/pdf', $venta->pdf_url);
    }

    public function test_comprobante_rechazado_se_registra(): void
    {
        Http::fake([
            'api.nubefact.com/*' => Http::response([
                'aceptada_por_sunat' => false,
                'sunat_description' => 'El RUC del emisor no está habilitado.',
            ], 200),
        ]);

        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload());

        $venta = Venta::firstOrFail();
        $response->assertSessionHas('error');

        $this->assertEquals('rejected', $venta->estado_sunat);
        $this->assertStringContainsString('rechazó', (string) session('error'));
    }

    public function test_comprobante_generado_sin_aceptacion_sunat_se_marca_generado(): void
    {
        Http::fake([
            'api.nubefact.com/*' => Http::response([
                'aceptada_por_sunat' => false,
                'enlace_del_pdf' => 'https://example.com/pdf',
                'enlace_del_xml' => 'https://example.com/xml',
                'enlace_del_cdr' => '',
                'codigo_hash' => 'abc123',
            ], 200),
        ]);

        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload());

        $venta = Venta::firstOrFail();

        $response->assertSessionHas('success');
        $this->assertEquals('generated', $venta->estado_sunat);
        $this->assertEquals('https://example.com/pdf', $venta->pdf_url);
        $this->assertNull($venta->sunat_status_label);
    }

    public function test_documento_duplicado_recupera_enlaces_guardados(): void
    {
        $venta = Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create([
                'tipo_comprobante' => 'boleta',
                'serie' => 'B001',
                'numero' => 1,
                'estado' => 'paid',
                'estado_sunat' => 'error',
                'descripcion_sunat' => 'Este documento ya existe en NubeFacT (HTTP 400)',
                'pdf_url' => 'https://example.com/existing.pdf',
                'xml_url' => 'https://example.com/existing.xml',
                'hash_sunat' => 'hash-existing',
                'respuesta_sunat' => [
                    'aceptada_por_sunat' => false,
                    'enlace_del_pdf' => 'https://example.com/existing.pdf',
                    'enlace_del_xml' => 'https://example.com/existing.xml',
                    'codigo_hash' => 'hash-existing',
                ],
            ]);

        $venta->detalles()->create([
            'producto_id' => $this->producto->id,
            'cantidad' => 1,
            'precio_unitario' => 100,
            'total' => 100,
        ]);
        $venta->calcularTotales();

        Http::fake([
            'api.nubefact.com/*' => Http::response([
                'errors' => 'Este documento ya existe en NubeFacT',
            ], 400),
        ]);

        $response = $this->actingAs($this->user)->post("/ventas/{$venta->id}/emit");

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $venta->refresh();

        $this->assertEquals('generated', $venta->estado_sunat);
        $this->assertEquals('https://example.com/existing.pdf', $venta->pdf_url);
        $this->assertEquals('https://example.com/existing.xml', $venta->xml_url);
        $this->assertEquals('hash-existing', $venta->hash_sunat);
    }

    public function test_documento_duplicado_usa_enlaces_del_error(): void
    {
        $venta = Venta::factory()
            ->for($this->tenant)
            ->for($this->cliente)
            ->create([
                'tipo_comprobante' => 'boleta',
                'serie' => 'B001',
                'numero' => 2,
                'estado' => 'paid',
                'estado_sunat' => 'error',
            ]);

        $venta->detalles()->create([
            'producto_id' => $this->producto->id,
            'cantidad' => 1,
            'precio_unitario' => 100,
            'total' => 100,
        ]);
        $venta->calcularTotales();

        Http::fake([
            'api.nubefact.com/*' => Http::response([
                'errors' => 'Este documento ya existe en NubeFacT',
                'enlace_del_pdf' => 'https://example.com/recovered.pdf',
                'enlace_del_xml' => 'https://example.com/recovered.xml',
                'codigo_hash' => 'hash-recovered',
            ], 400),
        ]);

        $response = $this->actingAs($this->user)->post("/ventas/{$venta->id}/emit");

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $venta->refresh();

        $this->assertEquals('generated', $venta->estado_sunat);
        $this->assertEquals('https://example.com/recovered.pdf', $venta->pdf_url);
        $this->assertEquals('https://example.com/recovered.xml', $venta->xml_url);
        $this->assertEquals('hash-recovered', $venta->hash_sunat);
    }

    public function test_error_http_de_nubefact_se_registra(): void
    {
        Http::fake([
            'api.nubefact.com/*' => Http::response([
                'errors' => 'La serie B001 ya existe.',
            ], 422),
        ]);

        $response = $this->actingAs($this->user)->post('/punto-de-venta/checkout', $this->payload());

        $venta = Venta::firstOrFail();
        $response->assertSessionHas('error');

        $this->assertEquals('error', $venta->estado_sunat);
        $this->assertStringContainsString('La serie B001 ya existe.', (string) $venta->descripcion_sunat);
    }
}
