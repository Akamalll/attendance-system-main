<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // No-op: revert requested. Keep existing roles unchanged.

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            return; // do nothing
        }

        if ($driver === 'pgsql') {
            return; // do nothing
        }
        // Other drivers: keep as-is (assume string), roles already normalized above
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            return;
        }

        if ($driver === 'pgsql') {
            return;
        }
        // Other drivers: no-op
    }
};


