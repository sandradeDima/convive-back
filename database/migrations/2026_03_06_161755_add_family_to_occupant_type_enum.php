<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL requires re-declaring the full ENUM to modify it
        DB::statement("ALTER TABLE profiles MODIFY COLUMN occupant_type ENUM('owner', 'tenant', 'family') NULL");
    }

    public function down(): void
    {
        // Remove 'family' entries first to avoid constraint errors on rollback
        DB::statement("UPDATE profiles SET occupant_type = 'tenant' WHERE occupant_type = 'family'");
        DB::statement("ALTER TABLE profiles MODIFY COLUMN occupant_type ENUM('owner', 'tenant') NULL");
    }
};
