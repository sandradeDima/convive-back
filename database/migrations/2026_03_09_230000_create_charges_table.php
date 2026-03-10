<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominium_id')->constrained('condominiums')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('amount', 10, 2);
            $table->enum('type', ['recurrente', 'unico'])->default('recurrente');
            $table->enum('frequency', ['mensual', 'bimestral', 'trimestral', 'semestral', 'anual'])->default('mensual');
            $table->unsignedTinyInteger('day_of_month')->default(10);
            $table->date('charge_date')->nullable(); // For one-time charges
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('condominium_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charges');
    }
};
