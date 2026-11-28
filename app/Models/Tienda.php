<?php

namespace App\Models;

use App\Concerns\MapsEnglishAttributes;
use App\Services\Media\MediaService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tienda extends Model
{
    use HasFactory, MapsEnglishAttributes, SoftDeletes;

    protected $table = 'tiendas';

    protected function englishAliases(): array
    {
        return [
            'name' => 'nombre',
            'phone' => 'telefono',
            'address' => 'direccion',
            'logo_path' => 'ruta_logo',
            'logo_thumbnail_path' => 'ruta_logo_miniatura',
            'is_active' => 'activo',
            'max_cashiers' => 'max_cajeros',
            'tenant_id' => 'tienda_id',
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'nombre',
        'email',
        'telefono',
        'direccion',
        'ruta_logo',
        'ruta_logo_miniatura',
        'activo',
        'max_cajeros',
    ];

    /**
     * The attributes that should be appended to the model.
     *
     * @var array<string>
     */
    protected $appends = ['logo_url', 'logo_thumbnail_url'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'max_cajeros' => 'integer',
        ];
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'tienda_id');
    }

    public function cajeros(): HasMany
    {
        return $this->hasMany(User::class, 'tienda_id')->where('rol', User::ROLE_CASHIER);
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'tienda_id');
    }

    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class, 'tienda_id');
    }

    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class, 'tienda_id');
    }

    public function proveedores(): HasMany
    {
        return $this->hasMany(Proveedor::class, 'tienda_id');
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'tienda_id');
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'tienda_id');
    }

    /**
     * English API aliases.
     */
    public function users(): HasMany
    {
        return $this->usuarios();
    }

    public function products(): HasMany
    {
        return $this->productos();
    }

    public function categories(): HasMany
    {
        return $this->categorias();
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->ruta_logo
                ? app(MediaService::class)->url($this->ruta_logo)
                : null
        );
    }

    protected function logoThumbnailUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->ruta_logo_miniatura
                ? app(MediaService::class)->url($this->ruta_logo_miniatura)
                : null
        );
    }

    protected static function booted(): void
    {
        static::deleting(function (Tienda $tienda) {
            if ($tienda->ruta_logo || $tienda->ruta_logo_miniatura) {
                app(MediaService::class)->deleteImage(
                    $tienda->ruta_logo,
                    $tienda->ruta_logo_miniatura
                );
            }
        });
    }
}
