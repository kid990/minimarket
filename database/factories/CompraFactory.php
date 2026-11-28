<?php

namespace Database\Factories;

use App\Models\Compra;
use App\Models\Tienda;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Compra>
 */
class CompraFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fechaOrden = $this->faker->dateTimeBetween('-30 days', 'now');
        $subtotal = $this->faker->randomFloat(2, 100, 5000);
        $igv = round($subtotal * 0.18, 2);

        return [
            'tienda_id' => Tienda::factory(),
            'proveedor_id' => ProveedorFactory::new(),
            'numero_orden' => 'OC-'.strtoupper($this->faker->unique()->bothify('????-###')),
            'estado' => $this->faker->randomElement(['draft', 'pending', 'received', 'cancelled']),
            'fecha_orden' => $fechaOrden,
            'fecha_entrega_esperada' => $this->faker->dateTimeBetween($fechaOrden, '+30 days'),
            'fecha_entrega_real' => $this->faker->optional()->dateTimeBetween($fechaOrden, '+30 days'),
            'subtotal' => $subtotal,
            'igv' => $igv,
            'total' => $subtotal + $igv,
            'notas' => $this->faker->optional()->text(200),
            'numero_referencia' => $this->faker->optional()->bothify('REF-########'),
        ];
    }
}
