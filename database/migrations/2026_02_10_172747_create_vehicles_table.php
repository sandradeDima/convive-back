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
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')
                ->constrained('units')
                ->onDelete('cascade');
            $table->string('plate')->unique();
            $table->string('brand');
            $table->string('model');
            $table->string('color')->nullable();
            $table->string('parking_spot')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Índices
            $table->index('unit_id');
            $table->index('plate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
