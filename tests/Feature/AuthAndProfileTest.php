<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_dashboard_and_profile(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_seeded_demo_teacher_can_login_and_view_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/login', [
            'email' => 'guru@sekolah.sch.id',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Budi Santoso, S.Pd.')
            ->assertSee('SMP Negeri 1 Nusantara')
            ->assertSee('2026/2027 (Ganjil)');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->from('/login')->post('/login', [
            'email' => 'guru@sekolah.sch.id',
            'password' => 'salah-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_teacher_can_update_profile_and_school_info(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::where('email', 'guru@sekolah.sch.id')->firstOrFail();

        $response = $this->actingAs($teacher)->put('/profile', [
            'name' => 'Budi Santoso, M.Pd.',
            'email' => 'guru@sekolah.sch.id',
            'nip_nuptk' => '198504122010011099',
            'school_name' => 'SMP Negeri 2 Nusantara',
            'principal_name' => 'Dra. Siti Aminah, M.Pd.',
            'principal_nip' => '197001011995022001',
        ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('status');

        $teacher->refresh();
        $this->assertSame('Budi Santoso, M.Pd.', $teacher->name);
        $this->assertSame('SMP Negeri 2 Nusantara', $teacher->school_name);
        $this->assertSame('Dra. Siti Aminah, M.Pd.', $teacher->principal_name);
    }

    public function test_authenticated_teacher_can_update_password(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::where('email', 'guru@sekolah.sch.id')->firstOrFail();

        $response = $this->actingAs($teacher)->put('/profile/password', [
            'current_password' => 'password123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect('/profile');
        $response->assertSessionHas('password_status');

        $teacher->refresh();
        $this->assertTrue(Hash::check('newpassword123', $teacher->password));
    }

    public function test_authenticated_teacher_can_logout(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::where('email', 'guru@sekolah.sch.id')->firstOrFail();

        $response = $this->actingAs($teacher)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
