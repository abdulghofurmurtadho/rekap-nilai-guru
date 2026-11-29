<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_register_and_login_pages_without_inline_js(): void
    {
        $loginResponse = $this->get('/login');
        $loginResponse->assertOk();
        $loginResponse->assertSee('Daftar Gratis Sekarang');
        $loginResponse->assertSee('Lupa kata sandi?');
        $loginResponse->assertSee('data-toggle-password', false);
        $this->assertDoesNotMatchRegularExpression(
            '/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i',
            (string) $loginResponse->getContent()
        );

        $registerResponse = $this->get('/register');
        $registerResponse->assertOk();
        $registerResponse->assertSee('Buat Akun Guru Baru');
        $registerResponse->assertSee('data-toggle-password', false);
        $this->assertDoesNotMatchRegularExpression(
            '/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i',
            (string) $registerResponse->getContent()
        );
    }

    public function test_new_teacher_can_register_and_is_automatically_logged_in_to_dashboard(): void
    {
        $response = $this->post('/register', [
            'name' => 'Siti Aminah, S.Pd.',
            'email' => 'siti.aminah@sekolah.sch.id',
            'password' => 'rahasia1234',
            'password_confirmation' => 'rahasia1234',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'siti.aminah@sekolah.sch.id')->firstOrFail();
        $this->assertSame('Siti Aminah, S.Pd.', $user->name);
        $this->assertSame('teacher', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('rahasia1234', $user->password));
    }

    public function test_registration_rejects_duplicate_email_and_short_or_unconfirmed_password(): void
    {
        User::factory()->create([
            'email' => 'existing@sekolah.sch.id',
        ]);

        // Duplicate email
        $this->from('/register')->post('/register', [
            'name' => 'Guru Duplikat',
            'email' => 'existing@sekolah.sch.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors('email');

        // Short password (< 8 characters)
        $this->from('/register')->post('/register', [
            'name' => 'Guru Pendek',
            'email' => 'pendek@sekolah.sch.id',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors('password');

        // Mismatched confirmation
        $this->from('/register')->post('/register', [
            'name' => 'Guru Beda',
            'email' => 'beda@sekolah.sch.id',
            'password' => 'password123',
            'password_confirmation' => 'password456',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_registration_endpoint_enforces_rate_limit(): void
    {
        // Trigger 6 failed validation attempts to exhaust throttle:6,1
        for ($i = 1; $i <= 6; $i++) {
            $this->post('/register', [
                'name' => '',
                'email' => 'invalid-email',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])->assertStatus(302);
        }

        // 7th request within the same minute must be throttled with 429 Too Many Requests
        $this->post('/register', [
            'name' => 'Spam Bot',
            'email' => 'spam@sekolah.sch.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(429);
    }

    public function test_admin_can_disable_public_registration_and_register_requests_are_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->assertTrue(SystemSetting::isPublicRegistrationAllowed());

        // Admin toggles public registration OFF
        $this->actingAs($admin)
            ->post(route('admin.settings.toggle-public-registration'))
            ->assertRedirect(route('admin.users.index'));

        $this->assertFalse(SystemSetting::isPublicRegistrationAllowed());

        auth()->logout();

        // /login hides the register link
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Daftar Gratis Sekarang');

        // /register shows the friendly closed message
        $this->get('/register')
            ->assertOk()
            ->assertSee('Pendaftaran Mandiri Sedang Ditutup Sementara');

        // POST /register is blocked with 403 Forbidden
        $this->post('/register', [
            'name' => 'Guru Terlambat',
            'email' => 'terlambat@sekolah.sch.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(403);

        $this->assertDatabaseMissing('users', ['email' => 'terlambat@sekolah.sch.id']);
    }
}
