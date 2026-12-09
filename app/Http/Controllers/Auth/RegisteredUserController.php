<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'registrationOpen' => SystemSetting::isPublicRegistrationAllowed(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! SystemSetting::isPublicRegistrationAllowed()) {
            abort(403, 'Pendaftaran akun guru mandiri saat ini sedang ditutup sementara oleh Administrator.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'name.required' => 'Nama lengkap & gelar wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah terdaftar. Silakan masuk menggunakan akun Anda.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.letters' => 'Kata sandi wajib mengandung huruf.',
            'password.numbers' => 'Kata sandi wajib mengandung kombinasi huruf dan angka.',
            'password.confirmed' => 'Pengulangan kata sandi tidak cocok.',
        ]);

        $user = new User();
        $user->forceFill([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => 'teacher',
            'is_active' => true,
            'is_vip_lifetime' => false,
            'vip_expires_at' => null,
        ]);
        $user->save();

        AuditLogger::log(
            $user->id,
            'REGISTER',
            'User',
            $user->id,
            "Guru baru mendaftar akun mandiri: {$user->name} ({$user->email})."
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('status', 'Selamat datang, '.$user->name.'! Akun guru Anda berhasil dibuat dan siap digunakan.');
    }
}
