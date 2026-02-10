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
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominium_id')
                ->constrained('condominiums')
                ->onDelete('cascade');
            $table->string('name'); // Ej: "Apt 4B", "Casa 12"
            $table->string('floor')->nullable();
            $table->enum('type', ['apartment', 'house'])->default('apartment');
            $table->timestamps();
            $table->softDeletes();

            // Índices
            $table->index('condominium_id');
            $table->index('type');
            $table->unique(['condominium_id', 'name']); // Nombre único por condominio
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
