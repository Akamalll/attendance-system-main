<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('administrator','koor','ICT','admin','helpdesk','user') DEFAULT 'ICT'");

        DB::table('users')
            ->whereRaw('LOWER(role) = ?', ['administrator'])
            ->update(['role' => 'admin']);

        DB::table('users')
            ->whereRaw('LOWER(role) = ?', ['koor'])
            ->update(['role' => 'helpdesk']);

        DB::table('users')
            ->whereRaw('LOWER(role) = ?', ['ict'])
            ->update(['role' => 'user']);

        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','helpdesk','user') DEFAULT 'user'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','helpdesk','user','administrator','koor','ICT') DEFAULT 'user'");

        DB::table('users')
            ->where('role', 'admin')
            ->update(['role' => 'administrator']);

        DB::table('users')
            ->where('role', 'helpdesk')
            ->update(['role' => 'koor']);

        DB::table('users')
            ->where('role', 'user')
            ->update(['role' => 'ICT']);

        DB::statement("ALTER TABLE users MODIFY role ENUM('administrator','koor','ICT') DEFAULT 'ICT'");
    }
};
