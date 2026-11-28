<?php

namespace App\Services\Nubefact;

use App\Models\Cliente;
use App\Models\Venta;
use Illuminate\Support\Facades\Log;
use Throwable;

class NubefactService
{
    public function __construct(private readonly NubefactClient $client) {}

    /**
     * Determine whether the Nubefact credentials are present.
     */
    public function isConfigured(): bool
    {
        return (bool) config('nubefact.enabled')
            && filled(config('nubefact.ruta'))
            && filled(config('nubefact.token'));
    }

    /**
     * Determine whether the document type is supported by Nubefact.
     */
    public function supports(?string $tipoComprobante): bool
    {
        return in_array($tipoComprobante, ['factura', 'boleta'], true);
    }

    /**
     * Reserve the series and correlative for a new electronic document.
     *
     * Must be called inside a database transaction.
     *
     * @return array{tipo_comprobante: string, serie: string, numero: int, estado_sunat: string}
     */
    public function prepareDocument(int $tiendaId, string $tipoComprobante): array
    {
        $serie = $this->seriesFor($tipoComprobante);

        $ultima = Venta::withoutGlobalScopes()
            ->where('tienda_id', $tiendaId)
            ->where('serie', $serie)
            ->orderByDesc('numero')
            ->lockForUpdate()
            ->first();

        return [
            'tipo_comprobante' => $tipoComprobante,
            'serie' => $serie,
            'numero' => ((int) ($ultima?->numero ?? 0)) + 1,
            'estado_sunat' => 'pending',
        ];
    }

    /**
     * Get the configured series for a document type.
     */
    public function seriesFor(string $tipoComprobante): string
    {
        return (string) config(
            "nubefact.series.{$tipoComprobante}",
            $tipoComprobante === 'factura' ? 'F001' : 'B001',
        );
    }

    /**
     * Whether the sale can be sent to Nubefact.
     */
    public function canEmit(Venta $venta): bool
    {
        return $this->isConfigured()
            && $this->supports($venta->tipo_comprobante)
            && $venta->numero !== null
            && ! in_array($venta->estado_sunat, ['accepted', 'generated'], true)
            && $venta->estado !== 'cancelled';
    }

    /**
     * Emit an electronic invoice or receipt and persist the SUNAT result.
     *
     * @return array{ok: bool, message: string}
     */
    public function emit(Venta $venta): array
    {
        if (! $this->supports($venta->tipo_comprobante)) {
            return ['ok' => false, 'message' => 'La venta no tiene un comprobante electrónico configurado.'];
        }

        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'Nubefact no está configurado. Revisa NUBEFACT_RUTA y NUBEFACT_TOKEN.'];
        }

        if ($venta->estado_sunat === 'accepted') {
            return ['ok' => true, 'message' => 'El comprobante ya fue aceptado por SUNAT.'];
        }

        if ($venta->estado_sunat === 'generated') {
            return ['ok' => true, 'message' => 'El comprobante ya fue generado.'];
        }

        $venta->loadMissing(['cliente', 'detalles.producto']);

        try {
            $response = $this->client->send($this->buildPayload($venta));
            $accepted = $this->isAccepted($response);
            $status = $accepted ? 'accepted' : $this->statusFromResponse($response);

            $venta->forceFill([
                'estado_sunat' => $status,
                'codigo_sunat' => $response['sunat_responsecode'] ?? null,
                'descripcion_sunat' => $this->descriptionFrom($response),
                'hash_sunat' => $response['codigo_hash'] ?? null,
                'pdf_url' => $response['enlace_del_pdf'] ?? null,
                'xml_url' => $response['enlace_del_xml'] ?? null,
                'cdr_url' => $response['enlace_del_cdr'] ?? null,
                'emitido_en' => now(),
                'respuesta_sunat' => $response,
            ])->save();

            return [
                'ok' => $status !== 'rejected',
                'message' => match ($status) {
                    'accepted' => 'Comprobante aceptado por SUNAT.',
                    'generated' => 'Comprobante generado.',
                    default => 'SUNAT rechazó el comprobante: '.($venta->descripcion_sunat ?: 'sin detalle.'),
                },
            ];
        } catch (Throwable $exception) {
            if ($this->isExistingDocumentError($exception)) {
                $response = $this->existingDocument($venta, $exception);

                if ($response !== null) {
                    $accepted = $this->isAccepted($response);
                    $status = $accepted ? 'accepted' : 'generated';

                    $venta->forceFill([
                        'estado_sunat' => $status,
                        'codigo_sunat' => $response['sunat_responsecode'] ?? $venta->codigo_sunat,
                        'descripcion_sunat' => null,
                        'hash_sunat' => $response['codigo_hash'] ?? $venta->hash_sunat,
                        'pdf_url' => $response['enlace_del_pdf'] ?? $venta->pdf_url,
                        'xml_url' => $response['enlace_del_xml'] ?? $venta->xml_url,
                        'cdr_url' => $response['enlace_del_cdr'] ?? $venta->cdr_url,
                        'emitido_en' => $venta->emitido_en ?? now(),
                        'respuesta_sunat' => $response,
                    ])->save();

                    return [
                        'ok' => true,
                        'message' => 'Comprobante ya generado.',
                    ];
                }
            }

            $venta->forceFill([
                'estado_sunat' => 'error',
                'descripcion_sunat' => $exception->getMessage(),
                'emitido_en' => now(),
            ])->save();

            Log::error('[nubefact] No se pudo emitir el comprobante', [
                'venta_id' => $venta->id,
                'error' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => $exception->getMessage()];
        }
    }

    /**
     * Build the JSON payload required by Nubefact.
     *
     * @return array<string, mixed>
     */
    public function buildPayload(Venta $venta): array
    {
        $igvPercentage = (float) config('nubefact.igv_percentage', 18);
        $igvRate = $igvPercentage / 100;

        [$customerDocumentType, $customerDocumentNumber] = $this->customerDocument(
            $venta->cliente,
            (string) $venta->tipo_comprobante,
        );

        $items = $venta->detalles->map(function ($item) use ($igvRate): array {
            $quantity = (float) $item->cantidad;
            $precioUnitario = round((float) $item->precio_unitario, 2);
            $valorUnitario = round($precioUnitario / (1 + $igvRate), 2);
            $totalLinea = round($precioUnitario * $quantity, 2);
            $subtotal = round($valorUnitario * $quantity, 2);
            $igv = round($totalLinea - $subtotal, 2);

            return [
                'unidad_de_medida' => 'NIU',
                'codigo' => $item->producto->sku ?: 'P-'.$item->producto->id,
                'descripcion' => $item->producto->nombre,
                'cantidad' => $quantity,
                'valor_unitario' => $valorUnitario,
                'precio_unitario' => $precioUnitario,
                'descuento' => '',
                'subtotal' => $subtotal,
                'tipo_de_igv' => 1,
                'igv' => $igv,
                'total' => $totalLinea,
                'anticipo_regularizacion' => false,
            ];
        })->values()->all();

        $totalGravada = round(collect($items)->sum('subtotal'), 2);
        $totalIgv = round(collect($items)->sum('igv'), 2);
        $total = round(collect($items)->sum('total'), 2);

        return [
            'operacion' => 'generar_comprobante',
            'tipo_de_comprobante' => $venta->tipo_comprobante === 'factura' ? 1 : 2,
            'serie' => $venta->serie,
            'numero' => (int) $venta->numero,
            'sunat_transaction' => 1,
            'cliente_tipo_de_documento' => $customerDocumentType,
            'cliente_numero_de_documento' => $customerDocumentNumber,
            'cliente_denominacion' => $venta->cliente->nombre,
            'cliente_direccion' => $venta->cliente->direccion ?: '-',
            'cliente_email' => $venta->cliente->email ?: '',
            'fecha_de_emision' => $venta->fecha_emision->format('d-m-Y'),
            'moneda' => 1,
            'porcentaje_de_igv' => $igvPercentage,
            'total_gravada' => $totalGravada,
            'total_igv' => $totalIgv,
            'total' => $total,
            'enviar_automaticamente_a_la_sunat' => true,
            'enviar_automaticamente_al_cliente' => (bool) config('nubefact.send_to_customer', false),
            'codigo_unico' => (string) $venta->id,
            'observaciones' => $venta->notas ?: '',
            'items' => $items,
        ];
    }

    /**
     * Resolve the SUNAT document type and number for the customer.
     *
     * @return array{0: int|string, 1: string}
     */
    private function customerDocument(Cliente $cliente, string $tipoComprobante): array
    {
        if ($cliente->es_generico) {
            return ['-', '-'];
        }

        $documento = preg_replace('/\D+/', '', (string) $cliente->numero_documento) ?? '';

        if ($tipoComprobante === 'factura') {
            if (strlen($documento) !== 11) {
                throw new NubefactException('Para emitir una factura el cliente debe tener un RUC de 11 dígitos.');
            }

            return [6, $documento];
        }

        return match (strlen($documento)) {
            11 => [6, $documento],
            8 => [1, $documento],
            default => ['-', '-'],
        };
    }

    /**
     * Determine whether the response represents a generated but not yet accepted document.
     *
     * @param  array<string, mixed>  $response
     */
    private function statusFromResponse(array $response): string
    {
        $hasPdf = filled($response['enlace_del_pdf'] ?? null);
        $hasSunatCode = filled($response['sunat_responsecode'] ?? null);
        $hasSunatDescription = filled($response['sunat_description'] ?? null);
        $hasError = filled($response['sunat_soap_error'] ?? null)
            || filled($response['errors'] ?? null);

        if ($hasPdf && ! $hasSunatCode && ! $hasSunatDescription && ! $hasError) {
            return 'generated';
        }

        return 'rejected';
    }

    /**
     * Whether the error is caused by an already existing document.
     */
    private function isExistingDocumentError(Throwable $exception): bool
    {
        return str_contains(
            mb_strtolower($exception->getMessage()),
            'documento ya existe',
        );
    }

    /**
     * Recover the existing document data from the error body or the stored response.
     *
     * @return array<string, mixed>|null
     */
    private function existingDocument(Venta $venta, Throwable $exception): ?array
    {
        if ($exception instanceof NubefactException) {
            $body = $exception->body();

            if (is_array($body) && filled($body['enlace_del_pdf'] ?? null)) {
                return $body;
            }
        }

        $stored = $venta->respuesta_sunat;

        if (is_array($stored) && filled($stored['enlace_del_pdf'] ?? null)) {
            return $stored;
        }

        if (filled($venta->pdf_url)) {
            return [
                'aceptada_por_sunat' => $venta->estado_sunat === 'accepted',
                'enlace_del_pdf' => $venta->pdf_url,
                'enlace_del_xml' => $venta->xml_url,
                'enlace_del_cdr' => $venta->cdr_url,
                'codigo_hash' => $venta->hash_sunat,
            ];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function isAccepted(array $response): bool
    {
        if (array_key_exists('aceptada_por_sunat', $response)) {
            return filter_var($response['aceptada_por_sunat'], FILTER_VALIDATE_BOOLEAN);
        }

        return (string) ($response['sunat_responsecode'] ?? '') === '0';
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function descriptionFrom(array $response): ?string
    {
        $description = $response['sunat_description']
            ?? $response['sunat_soap_error']
            ?? $response['errors']
            ?? null;

        if (is_array($description)) {
            $description = implode(' ', array_map(static fn ($item) => (string) $item, $description));
        }

        return is_string($description) && trim($description) !== '' ? trim($description) : null;
    }
}
