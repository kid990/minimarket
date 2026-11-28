<?php

namespace App\Models;

use App\Concerns\MapsEnglishAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleCompra extends Model
{
    use HasFactory, MapsEnglishAttributes;

    protected $table = 'detalle_compras';

    protected function englishAliases(): array
    {
        return [
            'purchase_id' => 'compra_id',
            'product_id' => 'producto_id',
            'quantity' => 'cantidad',
            'unit_price' => 'precio_unitario',
            'received_quantity' => 'cantidad_recibida',
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'compra_id',
        'producto_id',
        'cantidad',
        'precio_unitario',
        'total',
        'cantidad_recibida',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'precio_unitario' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
