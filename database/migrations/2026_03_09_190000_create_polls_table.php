<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominium_id')
                ->constrained('condominiums')
                ->onDelete('cascade');
            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('status', ['activa', 'cerrada', 'programada'])
                ->default('activa');
            $table->dateTime('end_date');
            $table->boolean('is_anonymous')->default(true);
            $table->boolean('allow_multiple_selection')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['condominium_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('polls');
    }
};
