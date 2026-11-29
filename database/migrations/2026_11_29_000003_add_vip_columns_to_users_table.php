<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_vip_lifetime')->default(false)->after('is_active');
            $table->timestamp('vip_expires_at')->nullable()->after('is_vip_lifetime');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['is_vip_lifetime', 'vip_expires_at']);
        });
    }
};
