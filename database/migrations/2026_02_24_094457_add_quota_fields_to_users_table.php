<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // only lecturers use this, but we keep it in users table (simple)
            $table->unsignedTinyInteger('quota')->default(3)->after('role');
            $table->boolean('is_available')->default(true)->after('quota');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['quota', 'is_available']);
        });
    }
};