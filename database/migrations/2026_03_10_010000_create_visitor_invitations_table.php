<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitor_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('condominium_id')->constrained('condominiums')->onDelete('cascade');
            $table->string('visitor_name')->nullable();
            $table->string('document_number')->nullable();
            $table->enum('type', ['specific', 'open']);
            $table->enum('status', ['active', 'expired', 'used', 'revoked'])->default('active');
            $table->date('start_date');
            $table->date('expiry_date')->nullable();
            $table->string('qr_code')->unique();
            $table->integer('limit_count')->nullable();
            $table->integer('use_count')->default(0);
            $table->json('allowed_days')->nullable();
            $table->string('vehicle_plate')->nullable();
            $table->string('vehicle_model')->nullable();
            $table->timestamps();

            $table->index(['unit_id', 'status']);
            $table->index('qr_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_invitations');
    }
};
