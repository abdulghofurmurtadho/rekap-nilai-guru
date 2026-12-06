<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->string('student_code', 50); // NIS / ID Unik disimpan sebagai STRING
            $table->string('full_name', 150);
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->enum('status', ['active', 'moved', 'graduated'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'class_id']);
            $table->index(['user_id', 'student_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
