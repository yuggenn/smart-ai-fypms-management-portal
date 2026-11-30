<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('archive_items', function (Blueprint $table) {
            $table->id();

            // who created/uploaded it (admin or lecturer)
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();

            // owner lecturer (optional if created by admin only)
            $table->foreignId('lecturer_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('title');
            $table->text('abstract')->nullable();
            $table->json('keywords')->nullable();
            $table->unsignedSmallInteger('year')->nullable();

            // access control
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->enum('visibility', ['all_lecturers', 'private', 'admin_only'])->default('all_lecturers');

            // files
            $table->string('document_path')->nullable();   // pdf/doc/docx
            $table->string('attachment_path')->nullable(); // zip (optional)

            $table->timestamps();

            $table->index(['status', 'visibility', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_items');
    }
};