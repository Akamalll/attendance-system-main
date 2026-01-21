<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('presence_settings', function (Blueprint $table) {
            $table->id();
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->time('check_in_start')->default('07:30:00');
            $table->time('check_in_end')->default('09:00:00');
            $table->time('check_out_start')->default('16:00:00');
            $table->time('check_out_end')->default('20:00:00');
            $table->time('late_threshold')->default('08:00:00');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presence_settings');
    }
};
