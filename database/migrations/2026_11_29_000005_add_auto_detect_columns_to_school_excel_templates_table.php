<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_excel_templates', function (Blueprint $table): void {
            $table->unsignedInteger('sample_row_count')->default(1)->after('start_row');
            $table->string('detected_summary', 500)->nullable()->after('column_mapping');
        });
    }

    public function down(): void
    {
        Schema::table('school_excel_templates', function (Blueprint $table): void {
            $table->dropColumn(['sample_row_count', 'detected_summary']);
        });
    }
};
