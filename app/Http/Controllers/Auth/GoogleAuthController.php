<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    private function googleDriver(): SocialiteProvider
    {
        $driver = Socialite::driver('google');
        $redirectUri = trim((string) config('services.google.redirect', ''));

        if ($redirectUri !== '' && $driver instanceof AbstractProvider) {
            $driver->redirectUrl($redirectUri);
        }

        return $driver;
    }

    public function redirect(): SymfonyRedirectResponse|RedirectResponse
    {
        if (
            blank(config('services.google.client_id'))
            || blank(config('services.google.client_secret'))
            || blank(config('services.google.redirect'))
        ) {
            return redirect()->route('login')->withErrors([
                'email' => 'Layanan masuk dengan Google belum dikonfigurasi. Silakan masuk menggunakan email dan kata sandi.',
            ]);
        }

        try {
            return $this->googleDriver()->redirect();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => 'Tidak dapat menghubungkan ke layanan Google saat ini. Silakan coba beberapa saat lagi.',
            ]);
        }
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Proses masuk dengan Google dibatalkan atau tidak disetujui. Silakan coba lagi atau gunakan email dan kata sandi.',
            ]);
        }

        try {
            $googleUser = $this->googleDriver()->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => 'Gagal memverifikasi sesi masuk Google Anda. Silakan ulangi proses masuk.',
            ]);
        }

        $googleId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));
        $rawName = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: ''));

        $rawClaims = (is_object($googleUser) && isset($googleUser->user) && is_array($googleUser->user))
            ? $googleUser->user
            : [];

        $isEmailVerified = true;
        if (array_key_exists('email_verified', $rawClaims)) {
            $isEmailVerified = filter_var($rawClaims['email_verified'], FILTER_VALIDATE_BOOLEAN);
        } elseif (array_key_exists('verified_email', $rawClaims)) {
            $isEmailVerified = filter_var($rawClaims['verified_email'], FILTER_VALIDATE_BOOLEAN);
        }

        if ($googleId === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $isEmailVerified) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Google Anda tidak memiliki alamat email yang terverifikasi.',
            ]);
        }

        $rawAvatar = trim((string) $googleUser->getAvatar());
        $safeAvatar = (
            $rawAvatar !== ''
            && mb_strlen($rawAvatar) <= 500
            && str_starts_with($rawAvatar, 'https://')
            && filter_var($rawAvatar, FILTER_VALIDATE_URL)
        ) ? $rawAvatar : null;

        try {
            $outcome = DB::transaction(function () use ($googleId, $email, $rawName, $safeAvatar): array {
                $user = User::query()
                    ->where('google_id', $googleId)
                    ->lockForUpdate()
                    ->first();

                if (! $user) {
                    $user = User::query()
                        ->where('email', $email)
                        ->lockForUpdate()
                        ->first();
                }

                if ($user) {
                    if (! $user->is_active) {
                        return [
                            'error' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Admin.',
                        ];
                    }

                    if (
                        $user->google_id !== null
                        && $user->google_id !== ''
                        && ! hash_equals((string) $user->google_id, $googleId)
                    ) {
                        return [
                            'error' => 'Alamat email ini sudah terhubung dengan akun Google yang berbeda.',
                        ];
                    }

                    $updates = [
                        'google_id' => $googleId,
                    ];

                    if ($safeAvatar !== null) {
                        $updates['avatar'] = $safeAvatar;
                    }

                    if ($user->email_verified_at === null) {
                        $updates['email_verified_at'] = now();
                    }

                    // Tautkan google_id & avatar tanpa pernah menimpa role, status aktif, password, maupun status VIP
                    $user->forceFill($updates)->save();

                    AuditLogger::log(
                        $user->id,
                        'LOGIN_GOOGLE',
                        'User',
                        $user->id,
                        $user->isAdmin()
                            ? 'Administrator masuk ke sistem menggunakan Google OAuth.'
                            : 'Guru masuk ke sistem menggunakan Google OAuth.'
                    );

                    return [
                        'user' => $user,
                        'is_new' => false,
                    ];
                }

                if (! SystemSetting::isPublicRegistrationAllowed()) {
                    return [
                        'error' => 'Pendaftaran akun guru mandiri saat ini sedang ditutup sementara oleh Administrator.',
                    ];
                }

                $fallbackName = (string) strstr($email, '@', true);
                $displayName = mb_substr($rawName !== '' ? $rawName : ($fallbackName !== '' ? $fallbackName : 'Guru Baru'), 0, 150);

                $newUser = new User();
                $newUser->forceFill([
                    'name' => $displayName,
                    'email' => $email,
                    'google_id' => $googleId,
                    'avatar' => $safeAvatar,
                    'email_verified_at' => now(),
                    'password' => null,
                    'role' => 'teacher',
                    'is_active' => true,
                    'is_vip_lifetime' => false,
                    'vip_expires_at' => null,
                ]);
                $newUser->save();

                AuditLogger::log(
                    $newUser->id,
                    'REGISTER_GOOGLE',
                    'User',
                    $newUser->id,
                    "Guru baru mendaftar melalui Google OAuth: {$newUser->name} ({$newUser->email})."
                );

                return [
                    'user' => $newUser,
                    'is_new' => true,
                ];
            });
        } catch (Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => 'Terjadi kendala saat memproses akun Google Anda. Silakan coba kembali.',
            ]);
        }

        if (isset($outcome['error'])) {
            return redirect()->route('login')->withErrors([
                'email' => $outcome['error'],
            ]);
        }

        /** @var User $authenticatedUser */
        $authenticatedUser = $outcome['user'];
        $isNewUser = (bool) ($outcome['is_new'] ?? false);

        Auth::login($authenticatedUser);
        $request->session()->regenerate();

        if ($authenticatedUser->isAdmin()) {
            return redirect()->route('admin.users.index');
        }

        if ($isNewUser) {
            return redirect()->route('dashboard')
                ->with('status', 'Selamat datang, '.$authenticatedUser->name.'! Akun guru Anda berhasil terhubung dengan Google.');
        }

        return redirect()->intended(route('dashboard'));
    }
}
