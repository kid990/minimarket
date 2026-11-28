<?php

namespace Database\Factories;

use App\Models\DetalleDevolucion;
use App\Models\Devolucion;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetalleDevolucion>
 */
class DetalleDevolucionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cantidad = $this->faker->numberBetween(1, 10);
        $precioUnitario = $this->faker->randomFloat(2, 10, 300);

        return [
            'devolucion_id' => Devolucion::factory(),
            'producto_id' => Producto::factory(),
            'cantidad' => $cantidad,
            'precio_unitario' => $precioUnitario,
            'total' => $cantidad * $precioUnitario,
        ];
    }
}
