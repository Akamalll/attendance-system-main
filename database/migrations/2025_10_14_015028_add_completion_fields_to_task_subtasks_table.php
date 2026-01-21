<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subtasks', function (Blueprint $table) {
            $table->string('completion_photo', 255)->nullable()->after('completed_at');
            $table->text('completion_note')->nullable()->after('completion_photo');
            $table->foreignId('completed_by')->nullable()->after('completion_note')->constrained('users')->nullOnDelete();

            $table->index('completed_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subtasks', function (Blueprint $table) {
            $table->dropIndex(['completed_by']);
            $table->dropConstrainedForeignId('completed_by');
            $table->dropColumn(['completion_photo', 'completion_note']);
        });
    }
};
