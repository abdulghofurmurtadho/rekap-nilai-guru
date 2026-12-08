<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\VoucherCode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::where('email', 'admin@rekapnilai.id')->delete();

        $adminEmail = trim((string) (env('ADMIN_EMAIL') ?? config('app.admin.email', '')));
        $adminPassword = (string) (env('ADMIN_PASSWORD') ?? config('app.admin.password', ''));
        $adminName = trim((string) (env('ADMIN_NAME') ?? config('app.admin.name', 'Administrator Sistem')));

        if ($adminEmail === '' || $adminPassword === '') {
            throw new RuntimeException(
                'ADMIN_EMAIL dan ADMIN_PASSWORD wajib diatur di file .env sebelum menjalankan AdminSeeder.'
            );
        }

        $normalizedEmail = strtolower($adminEmail);

        $admin = User::where('email', $normalizedEmail)->first();
        if (! $admin) {
            $admin = new User();
            $admin->forceFill([
                'name' => $adminName !== '' ? $adminName : 'Administrator Sistem',
                'email' => $normalizedEmail,
                'email_verified_at' => now(),
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'is_active' => true,
            ]);
            $admin->save();
        }

        VoucherCode::firstOrCreate(
            ['code' => 'VIP-IBU-SPESIAL'],
            [
                'label' => 'Akses VIP Selamanya Khusus',
                'duration_days' => null,
                'is_lifetime' => true,
                'max_uses' => 10,
                'used_count' => 0,
                'expires_at' => null,
                'created_by' => $admin->id,
            ]
        );

        VoucherCode::firstOrCreate(
            ['code' => 'GURU-PRO-30D'],
            [
                'label' => 'Paket Pro 30 Hari',
                'duration_days' => 30,
                'is_lifetime' => false,
                'max_uses' => 50,
                'used_count' => 0,
                'expires_at' => null,
                'created_by' => $admin->id,
            ]
        );
    }
}
