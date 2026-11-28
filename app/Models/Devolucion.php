<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use App\Concerns\MapsEnglishAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Devolucion extends Model
{
    use BelongsToTenant, HasFactory, MapsEnglishAttributes, SoftDeletes;

    protected $table = 'devoluciones';

    protected function englishAliases(): array
    {
        return [
            'sale_id' => 'venta_id',
            'return_number' => 'numero_devolucion',
            'return_date' => 'fecha_devolucion',
            'reason' => 'motivo',
            'notes' => 'notas',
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
        'venta_id',
        'sesion_caja_id',
        'numero_devolucion',
        'fecha_devolucion',
        'total',
        'motivo',
        'metodo_reembolso',
        'reingresa_stock',
        'notas',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'fecha_devolucion' => 'date',
        'total' => 'decimal:2',
        'reingresa_stock' => 'boolean',
    ];

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    public function sesionCaja(): BelongsTo
    {
        return $this->belongsTo(SesionCaja::class, 'sesion_caja_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleDevolucion::class, 'devolucion_id');
    }

    /**
     * English API aliases.
     */
    public function sale(): BelongsTo
    {
        return $this->venta();
    }

    public function items(): HasMany
    {
        return $this->detalles();
    }

    public function calcularTotal(): void
    {
        $this->total = $this->detalles()->sum('total');
        $this->save();
    }
}
