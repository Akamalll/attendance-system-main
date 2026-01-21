<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('administrator','koor','ICT','SCM','HSSE') DEFAULT 'ICT'");
            DB::table('users')->whereIn('role', ['Superadmin', 'superadmin'])->update(['role' => 'administrator']);
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement("ALTER TYPE users_role_enum ADD VALUE IF NOT EXISTS 'administrator'");
            DB::table('users')->whereIn('role', ['Superadmin', 'superadmin'])->update(['role' => 'administrator']);
            return;
        }

        DB::table('users')->whereIn('role', ['Superadmin', 'superadmin'])->update(['role' => 'administrator']);
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('koor','ICT','SCM','HSSE') DEFAULT 'ICT'");
            DB::table('users')->where('role', 'administrator')->update(['role' => 'koor']);
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement("ALTER TYPE users_role_enum RENAME TO users_role_enum_old");
            DB::statement("CREATE TYPE users_role_enum AS ENUM ('koor','ICT','SCM','HSSE')");
            DB::statement("ALTER TABLE users ALTER COLUMN role TYPE users_role_enum USING role::text::users_role_enum");
            DB::statement("DROP TYPE users_role_enum_old");
            DB::table('users')->where('role', 'administrator')->update(['role' => 'koor']);
            return;
        }

        DB::table('users')->where('role', 'administrator')->update(['role' => 'koor']);
    }
};

