<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::table('proposals', function (Blueprint $table) {
        $table->foreignId('supervisor_id')
            ->nullable()
            ->after('user_id')
            ->constrained('users')
            ->nullOnDelete();

        $table->text('review_comment')->nullable()->after('status');
        $table->timestamp('reviewed_at')->nullable()->after('review_comment');
        $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')
            ->constrained('users')->nullOnDelete();
    });
}

public function down(): void
{
    Schema::table('proposals', function (Blueprint $table) {
        $table->dropConstrainedForeignId('supervisor_id');
        $table->dropColumn(['review_comment', 'reviewed_at']);
        $table->dropConstrainedForeignId('reviewed_by');
    });
}
};
