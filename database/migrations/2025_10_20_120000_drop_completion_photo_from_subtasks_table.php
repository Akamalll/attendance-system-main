<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subtasks', function (Blueprint $table) {
            if (Schema::hasColumn('subtasks', 'completion_photo')) {
                $table->dropColumn('completion_photo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('subtasks', function (Blueprint $table) {
            if (! Schema::hasColumn('subtasks', 'completion_photo')) {
                $table->string('completion_photo')->nullable();
            }
        });
    }
};
