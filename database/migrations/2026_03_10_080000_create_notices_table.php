<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominium_id')->constrained('condominiums')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->enum('type', ['aviso', 'comunicado', 'urgente'])->default('aviso');
            $table->enum('target', ['all', 'specific'])->default('all');
            $table->timestamps();

            $table->index(['condominium_id', 'created_at']);
        });

        Schema::create('notice_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained('notices')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();

            $table->unique(['notice_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_units');
        Schema::dropIfExists('notices');
    }
};
