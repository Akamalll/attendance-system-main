<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('task_attachments')) {
            Schema::create('task_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')
                    ->constrained('tasks')
                    ->cascadeOnDelete();
                $table->string('path', 255);
                $table->string('type', 50)->nullable();
                $table->foreignId('uploaded_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();

                $table->index(['task_id', 'created_at'], 'task_attachments_task_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('task_attachments');
    }
};

