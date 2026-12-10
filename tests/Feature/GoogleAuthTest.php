<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteTwoUser;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeSocialiteUser(
        string $id,
        string $email,
        string $name,
        bool $emailVerified = true,
        ?string $avatar = 'https://lh3.googleusercontent.com/a/default-avatar'
    ): SocialiteTwoUser {
        return (new SocialiteTwoUser())
            ->setRaw([
                'sub' => $id,
                'email' => $email,
                'email_verified' => $emailVerified,
                'name' => $name,
                'picture' => $avatar,
            ])
            ->map([
                'id' => $id,
                'nickname' => null,
                'name' => $name,
                'email' => $email,
                'avatar' => $avatar,
            ]);
    }

    public function test_login_and_register_pages_render_google_sign_in_button_without_inline_js(): void
    {
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $loginResponse->assertSee('Masuk dengan Google');
        $loginResponse->assertSee(route('auth.google'), false);
        $this->assertDoesNotMatchRegularExpression(
            '/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i',
            (string) $loginResponse->getContent()
        );

        $registerResponse = $this->get(route('register'));
        $registerResponse->assertOk();
        $registerResponse->assertSee('Masuk dengan Google');
        $registerResponse->assertSee(route('auth.google'), false);
        $this->assertDoesNotMatchRegularExpression(
            '/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i',
            (string) $registerResponse->getContent()
        );
    }

    public function test_google_redirect_endpoint_redirects_guest_to_google_oauth_consent_screen(): void
    {
        config([
            'services.google.client_id' => 'dummy-test-client.apps.googleusercontent.com',
            'services.google.client_secret' => 'dummy-non-secret-test-value',
            'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
        ]);

        $response = $this->get(route('auth.google'));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth', $location);
        $this->assertStringContainsString('client_id=dummy-test-client.apps.googleusercontent.com', $location);
        $this->assertStringContainsString(
            'redirect_uri='.rawurlencode('http://127.0.0.1:8000/auth/google/callback'),
            $location
        );
    }

    public function test_new_user_signing_in_with_google_is_registered_as_regular_teacher_with_nullable_password(): void
    {
        $googleUser = $this->makeSocialiteUser(
            'google-uid-1001',
            'Dewi.Lestari@sekolah.sch.id',
            'Dewi Lestari, S.Pd.'
        );

        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'dewi.lestari@sekolah.sch.id')->firstOrFail();
        $this->assertSame('Dewi Lestari, S.Pd.', $user->name);
        $this->assertSame('google-uid-1001', $user->google_id);
        $this->assertSame('https://lh3.googleusercontent.com/a/default-avatar', $user->avatar);
        $this->assertNull($user->getRawOriginal('password'));
        $this->assertSame('teacher', $user->role);
        $this->assertFalse($user->isAdmin());
        $this->assertTrue((bool) $user->is_active);
        $this->assertFalse((bool) $user->is_vip_lifetime);
        $this->assertNull($user->vip_expires_at);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_existing_user_signing_in_with_google_links_google_id_without_overwriting_role_vip_or_password(): void
    {
        $vipTeacher = new User();
        $vipTeacher->forceFill([
            'name' => 'Rudi Hartono, M.Pd.',
            'email' => 'rudi.vip@sekolah.sch.id',
            'password' => Hash::make('SandiLokal99'),
            'role' => 'teacher',
            'is_active' => true,
            'is_vip_lifetime' => true,
            'vip_expires_at' => null,
        ]);
        $vipTeacher->save();

        $googleUser = $this->makeSocialiteUser(
            'google-vip-2002',
            'rudi.vip@sekolah.sch.id',
            'Rudi Hartono'
        );

        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($vipTeacher);

        $vipTeacher->refresh();
        $this->assertSame('google-vip-2002', $vipTeacher->google_id);
        $this->assertSame('teacher', $vipTeacher->role);
        $this->assertTrue((bool) $vipTeacher->is_vip_lifetime);
        $this->assertTrue(Hash::check('SandiLokal99', (string) $vipTeacher->password));

        // Verify mass assignment on User still rejects google_id, role, and VIP flags
        $probe = new User();
        $probe->fill([
            'name' => 'Probe',
            'email' => 'probe@sekolah.sch.id',
            'google_id' => 'injected-google-id',
            'role' => 'admin',
            'is_vip_lifetime' => true,
        ]);
        $this->assertNull($probe->google_id);
        $this->assertNull($probe->role);
        $this->assertNull($probe->is_vip_lifetime);
    }

    public function test_google_callback_handles_cancelled_login_exceptions_unverified_email_and_inactive_user_safely(): void
    {
        // 1. User cancels consent screen (?error=access_denied)
        $cancelResponse = $this->get(route('auth.google.callback', ['error' => 'access_denied']));
        $cancelResponse->assertRedirect(route('login'));
        $cancelResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        // 2. Socialite throws exception (e.g. invalid OAuth state or expired code)
        $failingProvider = Mockery::mock(SocialiteProvider::class);
        $failingProvider->shouldReceive('user')->once()->andThrow(new RuntimeException('Invalid OAuth state'));
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($failingProvider);

        $exceptionResponse = $this->get(route('auth.google.callback'));
        $exceptionResponse->assertRedirect(route('login'));
        $exceptionResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        // 3. Google account with unverified email is rejected
        $unverifiedGoogleUser = $this->makeSocialiteUser(
            'google-unverified-3003',
            'unverified@sekolah.sch.id',
            'Akun Belum Verifikasi',
            false
        );

        $unverifiedProvider = Mockery::mock(SocialiteProvider::class);
        $unverifiedProvider->shouldReceive('user')->once()->andReturn($unverifiedGoogleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($unverifiedProvider);

        $unverifiedResponse = $this->get(route('auth.google.callback'));
        $unverifiedResponse->assertRedirect(route('login'));
        $unverifiedResponse->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@sekolah.sch.id']);

        // 4. Deactivated teacher account cannot bypass deactivation via Google OAuth
        $inactiveTeacher = User::factory()->create([
            'email' => 'nonaktif@sekolah.sch.id',
            'role' => 'teacher',
            'is_active' => false,
        ]);

        $inactiveGoogleUser = $this->makeSocialiteUser(
            'google-inactive-4004',
            $inactiveTeacher->email,
            $inactiveTeacher->name
        );

        $inactiveProvider = Mockery::mock(SocialiteProvider::class);
        $inactiveProvider->shouldReceive('user')->once()->andReturn($inactiveGoogleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($inactiveProvider);

        $inactiveResponse = $this->get(route('auth.google.callback'));
        $inactiveResponse->assertRedirect(route('login'));
        $inactiveResponse->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
