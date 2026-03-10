<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominium_id')
                ->constrained('condominiums')
                ->onDelete('cascade');
            $table->foreignId('unit_id')->nullable()
                ->constrained('units')
                ->nullOnDelete();
            $table->string('unit_name')->nullable();
            $table->string('visitor_name');
            $table->string('visitor_dni')->nullable();
            $table->enum('type', ['visita', 'delivery', 'tecnico', 'otro'])
                ->default('visita');
            $table->string('plate')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['activo', 'salida'])
                ->default('activo');
            $table->timestamp('entry_at');
            $table->timestamp('exit_at')->nullable();
            $table->foreignId('registered_by')->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('exit_registered_by')->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['condominium_id', 'status']);
            $table->index('unit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_logs');
    }
};
