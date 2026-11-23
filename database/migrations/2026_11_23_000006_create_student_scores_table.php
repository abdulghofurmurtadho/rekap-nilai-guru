<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('component_id')->constrained('assessment_components')->cascadeOnDelete();
            $table->decimal('score', 5, 2)->nullable(); // NULL = belum diisi, 0 = nilai sah
            $table->string('notes', 255)->nullable();
            $table->foreignId('updated_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'component_id'], 'unique_student_component');
            $table->index(['user_id', 'component_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_scores');
    }
};
