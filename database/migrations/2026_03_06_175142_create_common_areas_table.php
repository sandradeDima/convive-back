<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('common_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominium_id')
                ->constrained('condominiums')
                ->onDelete('cascade');
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'maintenance', 'inactive'])->default('active');
            $table->enum('pricing_type', ['free', 'hourly', 'fixed'])->default('free');
            $table->decimal('price', 8, 2)->nullable()->default(0);
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->text('conditions')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('condominium_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('common_areas');
    }
};
