<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToTenant
{
    /**
     * Boot the trait and apply the global scope.
     */
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tienda', function (Builder $builder) {
            if (auth()->check() && auth()->user()->tienda_id) {
                $builder->where(
                    $builder->getModel()->getTable().'.tienda_id',
                    auth()->user()->tienda_id
                );
            }
        });

        static::creating(function ($model) {
            if (auth()->check() && ! $model->tienda_id) {
                $model->tienda_id = auth()->user()->tienda_id;
            }
        });
    }
}
