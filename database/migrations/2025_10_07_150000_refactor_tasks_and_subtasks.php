<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        if (Schema::hasTable('task_subtasks') && ! Schema::hasTable('subtasks')) {
            Schema::rename('task_subtasks', 'subtasks');
        }

        Schema::enableForeignKeyConstraints();

        if (Schema::hasColumn('tasks', 'progress')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->dropColumn('progress');
            });
        }

        if (Schema::hasColumn('tasks', 'fungsi')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->dropColumn('fungsi');
            });
        }

        if (Schema::hasColumn('tasks', 'status')) {
            $this->normalizeTaskStatuses();
        }

        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'status') && ! $this->indexExists('tasks', 'tasks_status_index')) {
                $table->index('status', 'tasks_status_index');
            }

            if (Schema::hasColumn('tasks', 'updated_at') && ! $this->indexExists('tasks', 'tasks_updated_at_index')) {
                $table->index('updated_at', 'tasks_updated_at_index');
            }
        });

        if (Schema::hasTable('subtasks')) {
            // 1) Drop FK task_id bila ada (apa pun nama constraint-nya)
            $fk = DB::selectOne("
                SELECT CONSTRAINT_NAME AS name
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'subtasks'
                AND COLUMN_NAME = 'task_id'
                AND REFERENCED_TABLE_NAME IS NOT NULL
                LIMIT 1
            ");
            if ($fk && !empty($fk->name)) {
                DB::statement("ALTER TABLE `subtasks` DROP FOREIGN KEY `{$fk->name}`");
            }

            // 2) Drop index lama di task_id bila tersisa (beberapa MySQL buat index otomatis)
            $idx = DB::selectOne("
                SELECT INDEX_NAME AS name
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'subtasks'
                AND INDEX_NAME IN ('subtasks_task_id_foreign','task_id','subtasks_task_id_index')
                LIMIT 1
            ");
            if ($idx && !empty($idx->name)) {
                DB::statement("ALTER TABLE `subtasks` DROP INDEX `{$idx->name}`");
            }

            // 3) Pastikan kolom FK bertipe UNSIGNED sebelum pasang FK baru
            $this->ensureSubtaskForeignKeyColumnIsUnsigned();

            // 4) Tambahkan FK & index-index yang kamu butuhkan
            Schema::table('subtasks', function (Blueprint $table) {
                // FK baru dengan nama konvensi Laravel
                $table->foreign('task_id')
                    ->references('id')
                    ->on('tasks')
                    ->cascadeOnDelete();

                if (! $this->indexExists('subtasks', 'subtasks_is_completed_index')) {
                    $table->index('is_completed', 'subtasks_is_completed_index');
                }
                if (! $this->indexExists('subtasks', 'subtasks_position_index')) {
                    $table->index('position', 'subtasks_position_index');
                }
                if (! $this->indexExists('subtasks', 'subtasks_completed_at_index')) {
                    $table->index('completed_at', 'subtasks_completed_at_index');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('subtasks')) {
            Schema::table('subtasks', function (Blueprint $table) {
                if ($this->indexExists('subtasks', 'subtasks_is_completed_index')) {
                    $table->dropIndex('subtasks_is_completed_index');
                }
                if ($this->indexExists('subtasks', 'subtasks_position_index')) {
                    $table->dropIndex('subtasks_position_index');
                }
                if ($this->indexExists('subtasks', 'subtasks_completed_at_index')) {
                    $table->dropIndex('subtasks_completed_at_index');
                }

                try {
                    $table->dropForeign(['task_id']);
                } catch (\Throwable $exception) {
                    // Ignore if already dropped.
                }
            });
        }

        if (Schema::hasTable('subtasks') && ! Schema::hasTable('task_subtasks')) {
            Schema::rename('subtasks', 'task_subtasks');
        }

        if (Schema::hasTable('task_subtasks')) {
            Schema::table('task_subtasks', function (Blueprint $table) {
                $table->foreign('task_id')
                    ->references('id')
                    ->on('tasks')
                    ->cascadeOnDelete();
            });
        }

        Schema::table('tasks', function (Blueprint $table) {
            if ($this->indexExists('tasks', 'tasks_status_index')) {
                $table->dropIndex('tasks_status_index');
            }

            if ($this->indexExists('tasks', 'tasks_updated_at_index')) {
                $table->dropIndex('tasks_updated_at_index');
            }

            if (! Schema::hasColumn('tasks', 'fungsi')) {
                $table->string('fungsi')->after('created_by');
            }

            if (! Schema::hasColumn('tasks', 'progress')) {
                $table->unsignedInteger('progress')->default(0)->after('fungsi');
            }
        });

        if (Schema::hasColumn('tasks', 'status')) {
            $this->restoreTaskStatuses();
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();
        $prefix = $connection->getTablePrefix();

        $result = DB::select(
            'SELECT COUNT(*) AS aggregate FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
            [$database, $prefix . $table, $index]
        );

        return ($result[0]->aggregate ?? 0) > 0;
    }

    private function ensureSubtaskForeignKeyColumnIsUnsigned(): void
    {
        if (! Schema::hasTable('subtasks') || ! Schema::hasColumn('subtasks', 'task_id')) {
            return;
        }

        $connection = Schema::getConnection();

        if ($connection->getDriverName() !== 'mysql') {
            return;
        }

        $table = $connection->getTablePrefix() . 'subtasks';
        $table = str_replace('`', '``', $table);

        DB::statement("ALTER TABLE `{$table}` MODIFY `task_id` BIGINT UNSIGNED NOT NULL");
    }

    private function normalizeTaskStatuses(): void
    {
        $mappings = [
            'complete' => 'Selesai',
            'completed' => 'Selesai',
            'selesai' => 'Selesai',
            'in progress' => 'On Progress',
            'in-progress' => 'On Progress',
            'on progress' => 'On Progress',
            'assigned' => 'Assigned',
            'pending' => 'Pending',
        ];

        foreach ($mappings as $source => $target) {
            DB::table('tasks')
                ->whereRaw('LOWER(status) = ?', [$source])
                ->update(['status' => $target]);
        }
    }

    private function restoreTaskStatuses(): void
    {
        $mappings = [
            'Selesai' => 'Complete',
            'On Progress' => 'In Progress',
        ];

        foreach ($mappings as $source => $target) {
            DB::table('tasks')
                ->where('status', $source)
                ->update(['status' => $target]);
        }
    }
};
