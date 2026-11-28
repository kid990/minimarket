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
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('numero_comprobante');
            $table->enum('estado', ['draft', 'pending', 'paid', 'cancelled'])->default('draft');
            $table->string('origen', 20)->default('manual');
            $table->string('metodo_pago', 20)->default('efectivo');
            $table->unsignedBigInteger('sesion_caja_id')->nullable();
            $table->string('tipo_comprobante', 20)->nullable();
            $table->string('serie', 10)->nullable();
            $table->unsignedBigInteger('numero')->nullable();
            $table->string('estado_sunat', 20)->nullable();
            $table->string('codigo_sunat', 20)->nullable();
            $table->text('descripcion_sunat')->nullable();
            $table->string('hash_sunat')->nullable();
            $table->text('pdf_url')->nullable();
            $table->text('xml_url')->nullable();
            $table->text('cdr_url')->nullable();
            $table->timestamp('emitido_en')->nullable();
            $table->json('respuesta_sunat')->nullable();
            $table->date('fecha_emision');
            $table->date('fecha_vencimiento')->nullable();
            $table->date('fecha_pago')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('igv', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('monto_pagado', 12, 2)->default(0);
            $table->decimal('vuelto', 12, 2)->default(0);
            $table->text('notas')->nullable();
            $table->string('numero_referencia')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tienda_id', 'numero_comprobante']);
            $table->unique(['tienda_id', 'serie', 'numero']);
            $table->index('tienda_id');
            $table->index('cliente_id');
            $table->index('numero_comprobante');
            $table->index('estado');
            $table->index('fecha_emision');
            $table->index('sesion_caja_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};
