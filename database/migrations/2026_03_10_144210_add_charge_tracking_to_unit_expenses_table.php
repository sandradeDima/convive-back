<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_expenses', function (Blueprint $table) {
            $table->unsignedBigInteger('charge_id')->nullable()->after('id');
            $table->string('period', 10)->nullable()->after('charge_id'); // e.g. "2026-03"

            $table->foreign('charge_id')->references('id')->on('charges')->onDelete('set null');
            $table->unique(['charge_id', 'unit_id', 'period'], 'unique_charge_unit_period');
        });
    }

    public function down(): void
    {
        Schema::table('unit_expenses', function (Blueprint $table) {
            $table->dropUnique('unique_charge_unit_period');
            $table->dropForeign(['charge_id']);
            $table->dropColumn(['charge_id', 'period']);
        });
    }
};
