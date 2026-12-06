<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_excel_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('file_path');
            $table->string('original_filename');
            $table->string('sheet_name', 100)->nullable();
            $table->unsignedInteger('start_row')->default(12);
            $table->json('header_mapping')->nullable();
            $table->json('column_mapping');
            $table->timestamps();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_excel_templates');
    }
};
