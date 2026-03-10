<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('condominium_id');
            $table->unsignedBigInteger('unit_id');
            $table->string('concept'); // 'Expensas Febrero 2026', etc.
            $table->decimal('amount', 10, 2);
            $table->date('due_date'); // Fecha de vencimiento
            $table->string('status')->default('pendiente'); // pendiente, pagado
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('payment_receipt_id')->nullable(); // Link to comprobante
            $table->timestamps();

            $table->foreign('condominium_id')->references('id')->on('condominiums')->onDelete('cascade');
            $table->foreign('unit_id')->references('id')->on('units')->onDelete('cascade');
            $table->foreign('payment_receipt_id')->references('id')->on('payment_receipts')->onDelete('set null');

            $table->index(['unit_id', 'status']);
            $table->index(['condominium_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_expenses');
    }
};
