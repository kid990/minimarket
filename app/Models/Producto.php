<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use App\Concerns\MapsEnglishAttributes;
use App\Services\Media\MediaService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Producto extends Model
{
    use BelongsToTenant, HasFactory, MapsEnglishAttributes, SoftDeletes;

    protected $table = 'productos';

    protected function englishAliases(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripcion',
            'sku' => 'sku',
            'price' => 'precio',
            'cost' => 'costo',
            'min_stock' => 'stock_minimo',
            'image_path' => 'ruta_imagen',
            'image_thumbnail_path' => 'ruta_miniatura',
            'is_active' => 'activo',
            'category_id' => 'categoria_id',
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
        'categoria_id',
        'nombre',
        'descripcion',
        'sku',
        'codigo_barras',
        'precio',
        'costo',
        'stock',
        'stock_minimo',
        'ruta_imagen',
        'ruta_miniatura',
        'activo',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'precio' => 'decimal:2',
        'costo' => 'decimal:2',
        'activo' => 'boolean',
    ];

    /**
     * The attributes that should be appended to the model.
     *
     * @var array<string>
     */
    protected $appends = ['image_url', 'thumbnail_url'];

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    /**
     * English API aliases.
     */
    public function category(): BelongsTo
    {
        return $this->categoria();
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->ruta_imagen
                ? app(MediaService::class)->url($this->ruta_imagen)
                : null
        );
    }

    protected function thumbnailUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->ruta_miniatura
                ? app(MediaService::class)->url($this->ruta_miniatura)
                : null
        );
    }

    protected static function booted(): void
    {
        static::deleting(function (Producto $producto) {
            if ($producto->ruta_imagen || $producto->ruta_miniatura) {
                app(MediaService::class)->deleteImage(
                    $producto->ruta_imagen,
                    $producto->ruta_miniatura
                );
            }
        });
    }
}
