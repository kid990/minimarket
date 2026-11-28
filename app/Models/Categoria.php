<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use App\Concerns\MapsEnglishAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Categoria extends Model
{
    use BelongsToTenant, HasFactory, MapsEnglishAttributes, SoftDeletes;

    protected $table = 'categorias';

    protected function englishAliases(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripcion',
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
        'descripcion',
    ];

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'categoria_id');
    }

    /**
     * English API aliases.
     */
    public function products(): HasMany
    {
        return $this->productos();
    }
}
