<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_provider_category', function (Blueprint $table) {
            $table->foreignId('service_provider_id')->constrained()->onDelete('cascade');
            $table->foreignId('service_provider_category_id')->constrained()->onDelete('cascade');
            $table->primary(['service_provider_id', 'service_provider_category_id'], 'sp_category_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_provider_category');
    }
};
