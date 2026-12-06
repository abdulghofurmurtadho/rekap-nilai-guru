<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordResetRequestController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:150'],
            'full_name' => ['required', 'string', 'max:150'],
            'verification_answer' => ['required', 'string', 'max:200'],
            'whatsapp_number' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $digits = preg_replace('/[^0-9]/', '', (string) $value) ?? '';
                    $len = strlen($digits);
                    if ($len < 9 || $len > 15) {
                        $fail('Nomor WhatsApp wajib terdiri dari 9 hingga 15 digit angka yang valid.');
                    }
                },
            ],
        ], [
            'email.required' => 'Alamat email akun wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'full_name.required' => 'Nama lengkap terdaftar wajib diisi.',
            'verification_answer.required' => 'Jawaban verifikasi (Nama Sekolah atau Nama Kelas) wajib diisi.',
            'whatsapp_number.required' => 'Nomor WhatsApp aktif wajib diisi.',
        ]);

        $email = strtolower(trim($validated['email']));
        $fullName = trim($validated['full_name']);
        $verificationAnswer = trim($validated['verification_answer']);
        $whatsappNumber = trim($validated['whatsapp_number']);

        // Anti-spam: reject duplicate pending request for the same email
        if (PasswordResetRequest::pending()->where('email', $email)->exists()) {
            return back()
                ->withErrors(['email' => 'Permintaan reset sandi untuk email ini sudah tercatat dan sedang menunggu diproses Admin.'])
                ->withInput();
        }

        $successMessage = 'Permintaan reset kata sandi Anda telah berhasil dikirim. Admin akan segera memverifikasi data Anda dan mengirimkan kata sandi baru melalui WhatsApp.';

        // Never process reset tickets for Administrator accounts, and return identical response to prevent Admin email enumeration
        if (User::where('email', $email)->where('role', 'admin')->exists()) {
            return redirect()->route('password.request')
                ->with('status', $successMessage);
        }

        $teacher = User::where('email', $email)
            ->where('role', 'teacher')
            ->first();

        $isMatch = false;
        if ($teacher) {
            $nameMatches = stripos($teacher->name, $fullName) !== false
                || stripos($fullName, $teacher->name) !== false;

            $answerMatches = false;
            $cleanAnswer = mb_strtolower($verificationAnswer);

            if ($teacher->school_name !== null && trim($teacher->school_name) !== '') {
                $schoolLower = mb_strtolower(trim($teacher->school_name));
                if ($schoolLower === $cleanAnswer || str_contains($schoolLower, $cleanAnswer) || str_contains($cleanAnswer, $schoolLower)) {
                    $answerMatches = true;
                }
            }

            if (! $answerMatches) {
                $classNames = Classroom::ownedBy($teacher->id)->pluck('name');
                foreach ($classNames as $className) {
                    $classLower = mb_strtolower(trim((string) $className));
                    if ($classLower !== '' && ($classLower === $cleanAnswer || str_contains($classLower, $cleanAnswer) || str_contains($cleanAnswer, $classLower))) {
                        $answerMatches = true;
                        break;
                    }
                }
            }

            $isMatch = $nameMatches && $answerMatches;
        }

        PasswordResetRequest::create([
            'user_id' => $teacher?->id,
            'email' => $email,
            'full_name' => $fullName,
            'whatsapp_number' => $whatsappNumber,
            'verification_answer' => $verificationAnswer,
            'is_verified_match' => $isMatch,
            'status' => 'pending',
        ]);

        return redirect()->route('password.request')
            ->with('status', $successMessage);
    }
}
