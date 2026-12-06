<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('name', 100); // Contoh: 'Tugas Harian', 'UTS', 'UAS'
            $table->decimal('weight_percentage', 5, 2); // Contoh: 30.00
            $table->integer('sort_order')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'class_id', 'subject_id'], 'idx_components_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_components');
    }
};
