<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proposals', function (Blueprint $table) {
            $table->id();

            // Owner (student)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Proposal data
            $table->string('title');
            $table->text('abstract')->nullable();

            // File info
            $table->string('file_path')->nullable();      // storage path: proposals/xxxx.pdf
            $table->string('file_name')->nullable();      // original file name
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();

            // Workflow
            $table->string('status')->default('pending'); // pending/approved/rejected
            $table->text('remarks')->nullable();          // lecturer/admin feedback later

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposals');
    }
};