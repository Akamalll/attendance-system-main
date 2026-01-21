<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tasks', 'status')) {
            return;
        }

        DB::table('tasks')
            ->select(['id', 'status'])
            ->orderBy('id')
            ->chunkById(200, function ($tasks) {
                foreach ($tasks as $task) {
                    $normalized = \App\Models\Task::canonicalStatus($task->status);
                    DB::table('tasks')->where('id', $task->id)->update(['status' => $normalized]);
                }
            });

        DB::statement("
            ALTER TABLE tasks
            MODIFY status ENUM('assigned','on_progress','finished','canceled') DEFAULT 'assigned'
        ");
    }

    public function down(): void
    {
        if (! Schema::hasColumn('tasks', 'status')) {
            return;
        }

        DB::statement("
            ALTER TABLE tasks
            MODIFY status VARCHAR(191) NULL
        ");
    }
};

