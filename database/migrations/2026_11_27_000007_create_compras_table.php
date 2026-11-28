<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
            $table->foreignId('proveedor_id')->constrained('proveedores')->cascadeOnDelete();
            $table->string('numero_orden');
            $table->enum('estado', ['draft', 'pending', 'received', 'cancelled'])->default('draft');
            $table->date('fecha_orden');
            $table->date('fecha_entrega_esperada')->nullable();
            $table->date('fecha_entrega_real')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('igv', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notas')->nullable();
            $table->string('numero_referencia')->nullable();
            $table->boolean('inventario_procesado')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tienda_id', 'numero_orden']);
            $table->index('tienda_id');
            $table->index('proveedor_id');
            $table->index('estado');
            $table->index('fecha_orden');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
