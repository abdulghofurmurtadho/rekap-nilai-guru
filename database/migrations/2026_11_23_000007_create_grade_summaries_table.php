<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grade_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->enum('status', ['TUNTAS', 'REMEDIAL', 'BELUM_LENGKAP'])->default('BELUM_LENGKAP');
            $table->timestamp('calculated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['student_id', 'subject_id', 'academic_year_id'], 'unique_student_subject_year');
            $table->index(['user_id', 'academic_year_id', 'subject_id'], 'idx_summaries_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_summaries');
    }
};
