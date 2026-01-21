<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'canceled_at')) {
                $table->timestamp('canceled_at')->nullable()->after('completed_at');
            }

            if (! Schema::hasColumn('tasks', 'canceled_by')) {
                $table->foreignId('canceled_by')
                    ->nullable()
                    ->after('canceled_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('tasks', 'cancel_reason')) {
                $table->text('cancel_reason')->nullable()->after('canceled_by');
            }

            if (! Schema::hasColumn('tasks', 'deleted_at')) {
                $table->softDeletes();
            }

            if (! Schema::hasColumn('tasks', 'status_updated_by')) {
                $table->foreignId('status_updated_by')
                    ->nullable()
                    ->after('updated_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });

        if (! Schema::hasTable('task_status_logs')) {
            Schema::create('task_status_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')
                    ->constrained('tasks')
                    ->cascadeOnDelete();
                $table->string('old_status', 50)->nullable();
                $table->string('new_status', 50);
                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->json('context')->nullable();
                $table->timestamps();

                $table->index(['task_id', 'created_at'], 'task_status_logs_task_created_idx');
            });
        }

        if (Schema::hasColumn('tasks', 'status')) {
            DB::table('tasks')
                ->select(['id', 'status'])
                ->orderBy('id')
                ->chunkById(200, function ($tasks) {
                    foreach ($tasks as $task) {
                        $normalized = strtolower(trim((string) $task->status));

                        $mapped = match ($normalized) {
                            'assigned', 'pending' => 'assigned',
                            'on progress', 'on_progress', 'in progress', 'in-progress' => 'on_progress',
                            'finished', 'selesai', 'complete', 'completed' => 'finished',
                            'canceled', 'cancelled' => 'canceled',
                            default => $normalized,
                        };

                        DB::table('tasks')
                            ->where('id', $task->id)
                            ->update(['status' => $mapped]);
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('task_status_logs')) {
            Schema::dropIfExists('task_status_logs');
        }

        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'status_updated_by')) {
                $table->dropForeign(['status_updated_by']);
                $table->dropColumn('status_updated_by');
            }

            if (Schema::hasColumn('tasks', 'cancel_reason')) {
                $table->dropColumn('cancel_reason');
            }

            if (Schema::hasColumn('tasks', 'canceled_by')) {
                $table->dropForeign(['canceled_by']);
                $table->dropColumn('canceled_by');
            }

            if (Schema::hasColumn('tasks', 'canceled_at')) {
                $table->dropColumn('canceled_at');
            }

            if (Schema::hasColumn('tasks', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
