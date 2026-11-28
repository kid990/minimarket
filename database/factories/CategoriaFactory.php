<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Tienda;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Categoria>
 */
class CategoriaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tienda_id' => Tienda::factory(),
            'nombre' => fake()->word(),
            'descripcion' => fake()->sentence(),
        ];
    }
}
