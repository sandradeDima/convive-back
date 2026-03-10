<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitor_invitation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_invitation_id')
                ->constrained('visitor_invitations')
                ->onDelete('cascade');
            $table->dateTime('entry_time');
            $table->dateTime('exit_time')->nullable();
            $table->string('guard_name')->nullable();
            $table->string('entrant_name')->nullable();
            $table->string('entrant_document')->nullable();
            $table->string('vehicle_plate')->nullable();
            $table->timestamps();

            $table->index('visitor_invitation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_invitation_logs');
    }
};
