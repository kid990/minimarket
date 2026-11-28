<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Tienda;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tienda = Tienda::factory();

        return [
            'tienda_id' => $tienda,
            'categoria_id' => Categoria::factory()->for($tienda),
            'nombre' => fake()->word(),
            'descripcion' => fake()->sentence(),
            'sku' => fake()->ean13(),
            'precio' => fake()->randomFloat(2, 10, 1000),
            'costo' => fake()->randomFloat(2, 5, 500),
            'stock' => fake()->numberBetween(0, 1000),
            'stock_minimo' => fake()->numberBetween(5, 50),
            'activo' => true,
        ];
    }
}
