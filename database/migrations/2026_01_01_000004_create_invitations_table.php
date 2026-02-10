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
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->foreignId('condominium_id')
                ->constrained('condominiums')
                ->onDelete('cascade');
            $table->enum('role', ['admin', 'resident', 'guard', 'board_member'])
                ->default('resident');
            $table->foreignId('unit_id')
                ->nullable()
                ->constrained('units')
                ->onDelete('set null');
            $table->string('token')->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('invited_by')
                ->nullable()
                ->constrained('users')
                ->onDelete('set null');
            $table->timestamps();

            // Índices
            $table->index('email');
            $table->index('condominium_id');
            $table->index('token');
            $table->index('expires_at');
            $table->index('accepted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
