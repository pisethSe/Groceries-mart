<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // SQLite already stores both VARCHAR and TEXT with text affinity.
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE users ALTER COLUMN avatar TYPE text');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // SQLite already stores both VARCHAR and TEXT with text affinity.
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE users ALTER COLUMN avatar TYPE varchar(255)');
    }
};
