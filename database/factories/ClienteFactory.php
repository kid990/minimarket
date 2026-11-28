<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Tienda;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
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
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'direccion' => fake()->address(),
            'numero_documento' => fake()->unique()->numerify('########'),
            'es_generico' => false,
        ];
    }
}
