<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', [
            'user' => Auth::user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'nip_nuptk' => ['nullable', 'string', 'max:50'],
            'school_name' => ['nullable', 'string', 'max:150'],
            'principal_name' => ['nullable', 'string', 'max:150'],
            'principal_nip' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama lengkap guru wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
        ]);

        $user->update($validated);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'UPDATE_PROFILE',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'summary_text' => 'Memperbarui profil guru dan informasi sekolah.',
        ]);

        return redirect()->route('profile.edit')
            ->with('status', 'Profil guru dan data sekolah berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $rules = [
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];

        if ($user->hasLocalPassword()) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $validated = $request->validate($rules, [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.letters' => 'Kata sandi baru wajib mengandung huruf.',
            'password.numbers' => 'Kata sandi baru wajib mengandung kombinasi huruf dan angka.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        if ($request->hasSession()) {
            $request->session()->regenerate();
            $request->session()->regenerateToken();
        }

        if (Schema::hasTable('sessions')) {
            $currentSessionId = $request->hasSession() ? $request->session()->getId() : '';
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->when($currentSessionId !== '', fn ($q) => $q->where('id', '!=', $currentSessionId))
                ->delete();
        }

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'UPDATE_PASSWORD',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'summary_text' => 'Memperbarui kata sandi akun guru.',
        ]);

        return redirect()->route('profile.edit')
            ->with('password_status', 'Kata sandi berhasil diperbarui.');
    }
}
