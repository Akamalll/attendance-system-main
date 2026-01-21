<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereIn(DB::raw('LOWER(role)'), ['scm', 'hsse', 'user'])
            ->delete();

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('administrator','koor','ICT') DEFAULT 'ICT'");
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TYPE users_role_enum RENAME TO users_role_enum_old');
            DB::statement("CREATE TYPE users_role_enum AS ENUM ('administrator','koor','ICT')");
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE users_role_enum USING role::text::users_role_enum');
            DB::statement('DROP TYPE users_role_enum_old');
            return;
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('administrator','koor','ICT','SCM','HSSE','user') DEFAULT 'ICT'");
            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TYPE users_role_enum RENAME TO users_role_enum_old');
            DB::statement("CREATE TYPE users_role_enum AS ENUM ('administrator','koor','ICT','SCM','HSSE','user')");
            DB::statement('ALTER TABLE users ALTER COLUMN role TYPE users_role_enum USING role::text::users_role_enum');
            DB::statement('DROP TYPE users_role_enum_old');
            return;
        }

        // Users removed in the up() migration are not restored in down()
    }
};
