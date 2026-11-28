<?php

namespace Database\Factories;

use App\Models\Proveedor;
use App\Models\Tienda;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Proveedor>
 */
class ProveedorFactory extends Factory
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
            'nombre' => fake()->company(),
            'email' => fake()->unique()->companyEmail(),
            'telefono' => fake()->phoneNumber(),
            'contacto' => fake()->name(),
            'direccion' => fake()->address(),
            'ruc' => fake()->unique()->numerify('###########'),
            'condiciones_pago' => fake()->randomElement(['NET 30', 'NET 60', 'NET 90', 'COD']),
            'activo' => true,
        ];
    }
}
