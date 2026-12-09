<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    private const WEAK_PASSWORDS = [
        'password',
        'password123',
        'admin',
        'admin123',
        'admin1234',
        'admin12345',
        '12345678',
        '123456789',
        'qwerty123',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminEmail = trim((string) (config('app.admin.email') ?? env('ADMIN_EMAIL', '')));
        $adminPassword = (string) (config('app.admin.password') ?? env('ADMIN_PASSWORD', ''));
        $adminName = trim((string) (config('app.admin.name') ?? env('ADMIN_NAME', 'Administrator Sistem')));

        if ($adminEmail === '' || $adminPassword === '') {
            throw new RuntimeException(
                'ADMIN_EMAIL dan ADMIN_PASSWORD wajib diatur di file .env sebelum menjalankan AdminSeeder.'
            );
        }

        if (mb_strlen($adminPassword) < 8 || in_array(strtolower($adminPassword), self::WEAK_PASSWORDS, true)) {
            throw new RuntimeException(
                'ADMIN_PASSWORD terlalu lemah. Gunakan minimal 8 karakter yang kuat dan bukan kata sandi default umum.'
            );
        }

        $normalizedEmail = strtolower($adminEmail);

        if ($normalizedEmail !== 'admin@rekapnilai.id') {
            User::where('email', 'admin@rekapnilai.id')->delete();
        }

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
    }
}
