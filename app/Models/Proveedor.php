<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use App\Concerns\MapsEnglishAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Proveedor extends Model
{
    use BelongsToTenant, HasFactory, MapsEnglishAttributes, SoftDeletes;

    protected $table = 'proveedores';

    protected function englishAliases(): array
    {
        return [
            'name' => 'nombre',
            'phone' => 'telefono',
            'contact_person' => 'contacto',
            'address' => 'direccion',
            'tax_id' => 'ruc',
            'payment_terms' => 'condiciones_pago',
            'is_active' => 'activo',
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
        'nombre',
        'email',
        'telefono',
        'contacto',
        'direccion',
        'ruc',
        'condiciones_pago',
        'activo',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'activo' => 'boolean',
    ];

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }
}
