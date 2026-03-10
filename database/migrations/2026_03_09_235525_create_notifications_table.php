<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('condominium_id')->nullable();
            $table->string('title');
            $table->text('body');
            $table->string('type')->default('general'); // general, payment, reservation, complaint, etc.
            $table->string('image_path')->nullable(); // Optional image
            $table->json('data')->nullable(); // Extra metadata (route, IDs, etc.)
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('condominium_id')->references('id')->on('condominiums')->onDelete('cascade');

            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
