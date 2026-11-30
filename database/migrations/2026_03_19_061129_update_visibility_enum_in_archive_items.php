<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        
        DB::statement("ALTER TABLE archive_items MODIFY COLUMN visibility ENUM('all_lecturers', 'private', 'admin_only', 'public') NOT NULL DEFAULT 'all_lecturers'");
    }

    public function down(): void
    {
        // If we ever reverse this, go back to the old list
        DB::statement("ALTER TABLE archive_items MODIFY COLUMN visibility ENUM('all_lecturers', 'private', 'admin_only') NOT NULL DEFAULT 'all_lecturers'");
    }
};