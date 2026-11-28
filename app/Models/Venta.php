<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use App\Concerns\MapsEnglishAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Venta extends Model
{
    use BelongsToTenant, HasFactory, MapsEnglishAttributes, SoftDeletes;

    public const METODOS_PAGO = ['efectivo', 'yape', 'plin', 'tarjeta'];

    protected $table = 'ventas';

    protected function englishAliases(): array
    {
        return [
            'customer_id' => 'cliente_id',
            'invoice_number' => 'numero_comprobante',
            'status' => 'estado',
            'source' => 'origen',
            'document_type' => 'tipo_comprobante',
            'document_series' => 'serie',
            'document_number' => 'numero',
            'sunat_status' => 'estado_sunat',
            'sunat_code' => 'codigo_sunat',
            'sunat_description' => 'descripcion_sunat',
            'sunat_hash' => 'hash_sunat',
            'sunat_pdf_url' => 'pdf_url',
            'sunat_xml_url' => 'xml_url',
            'sunat_cdr_url' => 'cdr_url',
            'sunat_emitted_at' => 'emitido_en',
            'sunat_response' => 'respuesta_sunat',
            'invoice_date' => 'fecha_emision',
            'due_date' => 'fecha_vencimiento',
            'payment_date' => 'fecha_pago',
            'tax' => 'igv',
            'amount_paid' => 'monto_pagado',
            'notes' => 'notas',
            'reference_number' => 'numero_referencia',
            'tenant_id' => 'tienda_id',
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'tienda_id',
        'cliente_id',
        'numero_comprobante',
        'estado',
        'origen',
        'metodo_pago',
        'sesion_caja_id',
        'tipo_comprobante',
        'serie',
        'numero',
        'estado_sunat',
        'codigo_sunat',
        'descripcion_sunat',
        'hash_sunat',
        'pdf_url',
        'xml_url',
        'cdr_url',
        'emitido_en',
        'respuesta_sunat',
        'fecha_emision',
        'fecha_vencimiento',
        'fecha_pago',
        'subtotal',
        'igv',
        'total',
        'monto_pagado',
        'vuelto',
        'notas',
        'numero_referencia',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'fecha_emision' => 'date',
        'fecha_vencimiento' => 'date',
        'fecha_pago' => 'date',
        'subtotal' => 'decimal:2',
        'igv' => 'decimal:2',
        'total' => 'decimal:2',
        'monto_pagado' => 'decimal:2',
        'vuelto' => 'decimal:2',
        'sesion_caja_id' => 'integer',
        'numero' => 'integer',
        'emitido_en' => 'datetime',
        'respuesta_sunat' => 'array',
    ];

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function sesionCaja(): BelongsTo
    {
        return $this->belongsTo(SesionCaja::class, 'sesion_caja_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'venta_id');
    }

    public function devoluciones(): HasMany
    {
        return $this->hasMany(Devolucion::class, 'venta_id');
    }

    /**
     * English API aliases.
     */
    public function customer(): BelongsTo
    {
        return $this->cliente();
    }

    public function items(): HasMany
    {
        return $this->detalles();
    }

    public function returns(): HasMany
    {
        return $this->devoluciones();
    }

    /**
     * Calculate totals assuming the product price already includes IGV.
     */
    public function calcularTotales(): void
    {
        $igvPercentage = (float) config('nubefact.igv_percentage', 18);
        $igvRate = $igvPercentage / 100;

        $total = (float) $this->detalles()->sum('total');

        $this->total = round($total, 2);
        $this->subtotal = round($total / (1 + $igvRate), 2);
        $this->igv = round((float) $this->total - (float) $this->subtotal, 2);
        $this->save();
    }

    public function getEstadoColorAttribute(): string
    {
        return match ($this->estado) {
            'draft' => 'gray',
            'pending' => 'yellow',
            'paid' => 'green',
            'cancelled' => 'red',
            default => 'gray',
        };
    }

    public function getRemainingAmountAttribute(): string
    {
        $remaining = (float) $this->total - (float) $this->monto_pagado;

        return number_format(max(0, $remaining), 2);
    }

    public function isElectronic(): bool
    {
        return in_array($this->tipo_comprobante, ['factura', 'boleta'], true);
    }

    public function getElectronicNumberAttribute(): ?string
    {
        if (! $this->isElectronic() || $this->numero === null) {
            return null;
        }

        return sprintf('%s-%08d', $this->serie, $this->numero);
    }

    public function getDocumentLabelAttribute(): ?string
    {
        if (! $this->isElectronic()) {
            return null;
        }

        $label = $this->tipo_comprobante === 'factura' ? 'Factura' : 'Boleta';

        return $this->electronic_number
            ? "{$label} {$this->electronic_number}"
            : $label;
    }

    public function getSunatStatusLabelAttribute(): ?string
    {
        return match ($this->estado_sunat) {
            'pending' => 'Pendiente de envio',
            'accepted' => 'Aceptado por SUNAT',
            'rejected' => 'Rechazado por SUNAT',
            'error' => 'Error de envio',
            default => null,
        };
    }

    public function getSunatStatusColorAttribute(): string
    {
        return match ($this->estado_sunat) {
            'accepted' => 'green',
            'pending', 'generated' => 'yellow',
            'rejected', 'error' => 'red',
            default => 'gray',
        };
    }

    public function getMetodoPagoLabelAttribute(): string
    {
        return match ($this->metodo_pago) {
            'efectivo' => 'Efectivo',
            'yape' => 'Yape',
            'plin' => 'Plin',
            'tarjeta' => 'Tarjeta',
            default => ucfirst((string) $this->metodo_pago),
        };
    }
}
