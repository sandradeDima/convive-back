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
        Schema::table('profiles', function (Blueprint $table) {
            // Add unit_id foreign key (nullable - only residents need this)
            $table->foreignId('unit_id')
                ->nullable()
                ->after('condominium_id')
                ->constrained('units')
                ->onDelete('cascade');
            
            // Add occupant_type (owner/tenant - only for residents)
            $table->enum('occupant_type', ['owner', 'tenant'])
                ->nullable()
                ->after('role');
            
            // Add index for unit_id
            $table->index('unit_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropForeign(['unit_id']);
            $table->dropColumn(['unit_id', 'occupant_type']);
        });
    }
};
