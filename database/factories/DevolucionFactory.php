<?php

namespace Database\Factories;

use App\Models\Devolucion;
use App\Models\Tienda;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Devolucion>
 */
class DevolucionFactory extends Factory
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
            'venta_id' => Venta::factory(),
            'numero_devolucion' => 'RET-'.strtoupper($this->faker->unique()->bothify('????-####')),
            'fecha_devolucion' => $this->faker->dateTimeBetween('-15 days', 'now'),
            'total' => 0,
            'motivo' => $this->faker->optional()->sentence(4),
            'notas' => $this->faker->optional()->text(120),
        ];
    }
}
