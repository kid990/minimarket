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
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tienda_id')
                ->nullable()
                ->after('id')
                ->constrained('tiendas')
                ->cascadeOnDelete();

            $table->string('rol', 20)->default('admin')->after('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tienda_id']);
            $table->dropColumn(['tienda_id', 'rol']);
        });
    }
};
