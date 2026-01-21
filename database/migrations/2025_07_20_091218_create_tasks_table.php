<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->text('deskripsi');
            $table->date('tenggat_waktu');
            $table->string('pic');
            $table->integer('progress')->default(0); // 0-100
            $table->string('status')->default("Assigned");
            $table->unsignedBigInteger('created_by');
            $table->string('fungsi');
            $table->string('pic_peminta');
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
}; 