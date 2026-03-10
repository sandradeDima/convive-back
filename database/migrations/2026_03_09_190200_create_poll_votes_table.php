<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')
                ->constrained('polls')
                ->onDelete('cascade');
            $table->foreignId('poll_option_id')
                ->constrained('poll_options')
                ->onDelete('cascade');
            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->foreignId('unit_id')
                ->nullable()
                ->constrained('units')
                ->nullOnDelete();
            $table->timestamps();

            // Un usuario solo puede votar una vez por encuesta (por opción si multiple)
            $table->unique(['poll_id', 'user_id', 'poll_option_id']);
            $table->index('poll_option_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_votes');
    }
};
