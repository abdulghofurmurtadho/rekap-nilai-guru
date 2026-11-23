<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 100); // Contoh: 'Matematika'
            $table->string('code', 20)->nullable();
            $table->decimal('kkm', 5, 2)->default(75.00);
            $table->enum('rounding_mode', ['nearest_int', 'decimal_1', 'decimal_2'])->default('decimal_2');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
