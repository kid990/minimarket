<?php

namespace Database\Factories;

use App\Models\Tienda;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Venta>
 */
class VentaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fechaEmision = $this->faker->dateTimeBetween('-30 days', 'now');
        $total = $this->faker->randomFloat(2, 100, 5000);
        $subtotal = round($total / 1.18, 2);

        return [
            'tienda_id' => Tienda::factory(),
            'cliente_id' => ClienteFactory::new(),
            'numero_comprobante' => 'INV-'.strtoupper($this->faker->unique()->bothify('????-###')),
            'estado' => $this->faker->randomElement(['draft', 'pending', 'paid', 'cancelled']),
            'origen' => 'manual',
            'fecha_emision' => $fechaEmision,
            'fecha_vencimiento' => $this->faker->dateTimeBetween($fechaEmision, '+30 days'),
            'fecha_pago' => $this->faker->optional()->dateTimeBetween($fechaEmision, '+30 days'),
            'subtotal' => $subtotal,
            'igv' => round($total - $subtotal, 2),
            'total' => $total,
            'monto_pagado' => $this->faker->randomElement([0, 0, $total * 0.5, $total]),
            'notas' => $this->faker->optional()->text(200),
            'numero_referencia' => $this->faker->optional()->bothify('REF-########'),
        ];
    }
}
