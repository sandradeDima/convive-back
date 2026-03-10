<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominium_id')
                ->constrained('condominiums')
                ->onDelete('cascade');
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('unit_id')
                ->nullable()
                ->constrained('units')
                ->nullOnDelete();
            $table->string('resident_name');
            $table->string('unit_number');
            $table->string('description')->default('Sin descripción');
            $table->string('carrier')->default('Otro');
            $table->enum('status', ['pendiente', 'entregado', 'devuelto'])
                ->default('pendiente');
            $table->text('notes')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('delivered_at')->nullable();
            $table->foreignId('received_by')->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('delivered_by')->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['condominium_id', 'status']);
            $table->index('unit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_packages');
    }
};
