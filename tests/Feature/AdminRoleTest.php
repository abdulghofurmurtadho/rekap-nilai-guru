<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_creates_default_admin_idempotently(): void
    {
        // Create legacy dummy admin first to verify AdminSeeder deletes it
        User::factory()->create([
            'email' => 'admin@rekapnilai.id',
            'role' => 'admin',
        ]);

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 'admin@rekapnilai.id']);

        $expectedEmail = strtolower((string) env('ADMIN_EMAIL', 'admin.test@example.com'));
        $expectedPassword = (string) env('ADMIN_PASSWORD', 'TestAdminPass123!');
        $expectedName = (string) env('ADMIN_NAME', 'Admin Pengujian');

        $admins = User::where('email', $expectedEmail)->get();
        $this->assertCount(1, $admins);

        $admin = $admins->first();
        $this->assertSame($expectedName, $admin->name);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isTeacher());
        $this->assertTrue(Hash::check($expectedPassword, $admin->password));

        // Verify re-seeding does NOT overwrite a manually changed Admin password
        $admin->forceFill(['password' => Hash::make('CustomChangedPass99!')])->save();
        $this->seed(AdminSeeder::class);
        $admin->refresh();
        $this->assertTrue(Hash::check('CustomChangedPass99!', $admin->password));
    }

    public function test_admin_login_redirects_to_admin_users_panel(): void
    {
        $this->seed(AdminSeeder::class);

        $response = $this->post('/login', [
            'email' => (string) env('ADMIN_EMAIL', 'admin.test@example.com'),
            'password' => (string) env('ADMIN_PASSWORD', 'TestAdminPass123!'),
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertAuthenticated();
    }

    public function test_teacher_login_redirects_to_dashboard_and_cannot_access_admin_routes(): void
    {
        $teacher = User::factory()->create([
            'email' => 'guru.aktif@sekolah.sch.id',
            'password' => Hash::make('guru12345'),
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $loginResponse = $this->post('/login', [
            'email' => 'guru.aktif@sekolah.sch.id',
            'password' => 'guru12345',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));

        $this->actingAs($teacher)->get('/admin/users')->assertStatus(403);
        $this->actingAs($teacher)->post('/admin/users', [
            'name' => 'Guru Baru',
            'email' => 'baru@sekolah.sch.id',
            'password' => 'password123',
        ])->assertStatus(403);
    }

    public function test_admin_accessing_teacher_routes_is_redirected_to_admin_panel(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $teacherRoutes = [
            '/dashboard',
            '/grades',
            '/students',
            '/school-templates',
            '/reports',
            '/backups',
        ];

        foreach ($teacherRoutes as $uri) {
            $this->actingAs($admin)
                ->get($uri)
                ->assertRedirect(route('admin.users.index'));
        }
    }

    public function test_admin_can_create_teacher_reset_password_and_toggle_active_status(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        // 1. Admin creates a new teacher account
        $createResponse = $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Rina Kartika, S.Pd.',
            'email' => 'rina@sekolah.sch.id',
            'password' => 'rahasia123',
            'school_name' => 'SMPN 2 Nusantara',
            'nip_nuptk' => '199001012015022001',
        ]);

        $createResponse->assertRedirect(route('admin.users.index'));

        $teacher = User::where('email', 'rina@sekolah.sch.id')->firstOrFail();
        $this->assertSame('teacher', $teacher->role);
        $this->assertTrue($teacher->is_active);
        $this->assertTrue(Hash::check('rahasia123', $teacher->password));

        // 2. Admin resets teacher password
        $resetResponse = $this->actingAs($admin)->put("/admin/users/{$teacher->id}/reset-password", [
            'password' => 'passwordbaru99',
            'password_confirmation' => 'passwordbaru99',
        ]);

        $resetResponse->assertRedirect(route('admin.users.index'));
        $teacher->refresh();
        $this->assertTrue(Hash::check('passwordbaru99', $teacher->password));

        // 3. Admin deactivates teacher account
        $toggleResponse = $this->actingAs($admin)->post("/admin/users/{$teacher->id}/toggle-active");
        $toggleResponse->assertRedirect(route('admin.users.index'));

        $teacher->refresh();
        $this->assertFalse($teacher->is_active);

        // 4. Deactivated teacher cannot log in
        auth()->logout();

        $failedLogin = $this->from('/login')->post('/login', [
            'email' => 'rina@sekolah.sch.id',
            'password' => 'passwordbaru99',
        ]);

        $failedLogin->assertRedirect('/login');
        $failedLogin->assertSessionHasErrors([
            'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Admin.',
        ]);
        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post("/admin/users/{$admin->id}/toggle-active");

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHasErrors('user');

        $admin->refresh();
        $this->assertTrue($admin->is_active);
    }

    public function test_admin_panel_view_contains_no_inline_javascript(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::factory()->create([
            'name' => 'Guru Uji',
            'role' => 'teacher',
        ]);

        $response = $this->actingAs($admin)->get('/admin/users');
        $response->assertOk();

        $html = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i', (string) $html);
    }
}
