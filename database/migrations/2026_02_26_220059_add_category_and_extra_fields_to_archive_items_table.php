<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('archive_items', function (Blueprint $table) {

            if (!Schema::hasColumn('archive_items', 'category')) {
                $table->string('category')->nullable()->after('year');
            }

            if (!Schema::hasColumn('archive_items', 'student_name')) {
                $table->string('student_name')->nullable()->after('title');
            }

            if (!Schema::hasColumn('archive_items', 'student_id_number')) {
                $table->string('student_id_number')->nullable()->after('student_name');
            }

            if (!Schema::hasColumn('archive_items', 'programme')) {
                $table->string('programme')->nullable()->after('student_id_number');
            }

            if (!Schema::hasColumn('archive_items', 'supervisor_name')) {
                $table->string('supervisor_name')->nullable()->after('category');
            }

            if (!Schema::hasColumn('archive_items', 'abstract')) {
                $table->text('abstract')->nullable()->after('supervisor_name');
            }

            if (!Schema::hasColumn('archive_items', 'keywords')) {
                $table->json('keywords')->nullable()->after('abstract');
            }

            if (!Schema::hasColumn('archive_items', 'is_published')) {
                $table->boolean('is_published')->default(true)->after('keywords');
            }

            // If you want these for lecturer items too:
            if (!Schema::hasColumn('archive_items', 'document_path')) {
                $table->string('document_path')->nullable()->after('is_published');
            }
            if (!Schema::hasColumn('archive_items', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('document_path');
            }
            if (!Schema::hasColumn('archive_items', 'status')) {
                $table->enum('status', ['draft', 'published'])->default('draft')->after('attachment_path');
            }
            if (!Schema::hasColumn('archive_items', 'visibility')) {
                $table->enum('visibility', ['all_lecturers', 'private', 'admin_only'])
                      ->default('all_lecturers')->after('status');
            }
            if (!Schema::hasColumn('archive_items', 'lecturer_id')) {
                $table->foreignId('lecturer_id')->nullable()->after('visibility')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('archive_items', function (Blueprint $table) {
            // Optional: drop columns if you want rollback
            // (Usually you can leave down() empty for patch migrations)
        });
    }
};