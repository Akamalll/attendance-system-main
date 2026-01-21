<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tasks')) {
            return;
        }

        if (! Schema::hasColumn('tasks', 'normalized_name')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->string('normalized_name')->nullable()->after('nama');
            });
        }

        DB::table('tasks')
            ->select(['id', 'nama'])
            ->orderBy('id')
            ->chunkById(200, function ($records): void {
                foreach ($records as $record) {
                    $normalized = $this->normalizeName($record->nama ?? null);

                    DB::table('tasks')
                        ->where('id', $record->id)
                        ->update(['normalized_name' => $normalized]);
                }
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tasks')) {
            return;
        }

        if (Schema::hasColumn('tasks', 'normalized_name')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->dropColumn('normalized_name');
            });
        }
    }

    private function normalizeName(?string $name): ?string
    {
        $normalized = Str::of((string) $name)
            ->squish()
            ->lower()
            ->toString();

        return $normalized === '' ? null : $normalized;
    }
};
