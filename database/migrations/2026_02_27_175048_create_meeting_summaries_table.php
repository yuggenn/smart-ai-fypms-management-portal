<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('meeting_summaries', function (Blueprint $table) {
            $table->id();

            // assumes you already have a consultations table from Booking System
            $table->foreignId('consultation_id')->constrained('consultations')->cascadeOnDelete();

            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('users')->cascadeOnDelete();

            $table->longText('summary_text');          // the minutes
            $table->json('action_items')->nullable();  // optional structured tasks list
            $table->timestamp('emailed_at')->nullable();

            $table->timestamps();

            $table->unique('consultation_id'); // 1 summary per meeting
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_summaries');
    }
};