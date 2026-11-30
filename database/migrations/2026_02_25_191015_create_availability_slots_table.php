<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('availability_slots', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lecturer_id')->constrained('users')->cascadeOnDelete();

            $table->dateTime('start_at');
            $table->dateTime('end_at');

            $table->boolean('is_active')->default(true);

            // quick helper for booking lock (also enforced by consultation table)
            $table->boolean('is_booked')->default(false);

            $table->timestamps();

            $table->index(['lecturer_id', 'start_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('availability_slots');
    }
};