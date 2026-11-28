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
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tienda_id')->constrained('tiendas')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('email')->nullable();
            $table->string('direccion')->nullable();
            $table->string('numero_documento')->nullable();
            $table->boolean('es_generico')->default(false);
            $table->timestamps();

            $table->unique(['tienda_id', 'numero_documento']);
            $table->index(['tienda_id', 'es_generico']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
