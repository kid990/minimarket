<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use App\Concerns\MapsEnglishAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Compra extends Model
{
    use BelongsToTenant, HasFactory, MapsEnglishAttributes, SoftDeletes;

    protected $table = 'compras';

    protected function englishAliases(): array
    {
        return [
            'supplier_id' => 'proveedor_id',
            'purchase_order_number' => 'numero_orden',
            'status' => 'estado',
            'order_date' => 'fecha_orden',
            'expected_delivery_date' => 'fecha_entrega_esperada',
            'actual_delivery_date' => 'fecha_entrega_real',
            'tax' => 'igv',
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
        'proveedor_id',
        'numero_orden',
        'estado',
        'fecha_orden',
        'fecha_entrega_esperada',
        'fecha_entrega_real',
        'subtotal',
        'igv',
        'total',
        'notas',
        'numero_referencia',
        'inventario_procesado',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'fecha_orden' => 'date',
        'fecha_entrega_esperada' => 'date',
        'fecha_entrega_real' => 'date',
        'subtotal' => 'decimal:2',
        'igv' => 'decimal:2',
        'total' => 'decimal:2',
        'inventario_procesado' => 'boolean',
    ];

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCompra::class, 'compra_id');
    }

    /**
     * English API aliases.
     */
    public function supplier(): BelongsTo
    {
        return $this->proveedor();
    }

    public function items(): HasMany
    {
        return $this->detalles();
    }

    public function calcularTotales(): void
    {
        $igvPercentage = (float) config('nubefact.igv_percentage', 18);

        $this->subtotal = $this->detalles()->sum('total');
        $this->igv = round((float) $this->subtotal * ($igvPercentage / 100), 2);
        $this->total = round((float) $this->subtotal + (float) $this->igv, 2);
        $this->save();
    }

    public function getEstadoColorAttribute(): string
    {
        return match ($this->estado) {
            'draft' => 'gray',
            'pending' => 'yellow',
            'received' => 'green',
            'cancelled' => 'red',
            default => 'gray',
        };
    }
}
