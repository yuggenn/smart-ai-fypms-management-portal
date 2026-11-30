<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('slot_id')->constrained('availability_slots')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('users')->cascadeOnDelete();

            // booked -> completed / cancelled
            $table->enum('status', ['booked', 'completed', 'cancelled'])->default('booked');

            $table->text('student_note')->nullable();
            $table->text('lecturer_note')->nullable();

            $table->timestamp('attended_at')->nullable();

            $table->timestamps();

            // Prevent double booking: one consultation per slot
            $table->unique('slot_id');
            $table->index(['student_id', 'status']);
            $table->index(['lecturer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultations');
    }
};