<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->enum('remedial_rule', ['cap_kkm', 'highest'])
                ->default('cap_kkm')
                ->after('rounding_mode');
        });

        Schema::table('grade_summaries', function (Blueprint $table) {
            $table->decimal('original_score', 5, 2)->nullable()->after('academic_year_id');
            $table->decimal('remedial_score', 5, 2)->nullable()->after('original_score');
            $table->enum('remedial_rule', ['cap_kkm', 'highest'])->nullable()->after('remedial_score');
            $table->boolean('is_remedial_passed')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('grade_summaries', function (Blueprint $table) {
            $table->dropColumn(['original_score', 'remedial_score', 'remedial_rule', 'is_remedial_passed']);
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->dropColumn('remedial_rule');
        });
    }
};
