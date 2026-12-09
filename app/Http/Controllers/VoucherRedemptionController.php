<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\VoucherCode;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoucherRedemptionController extends Controller
{
    public function redeem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:60'],
        ], [
            'code.required' => 'Silakan masukkan kode voucher VIP Anda.',
        ]);

        $cleanCode = strtoupper(trim($validated['code']));
        $userId = (int) Auth::id();

        $statusMessage = DB::transaction(function () use ($cleanCode, $userId): string {
            $voucher = VoucherCode::query()
                ->where('code', $cleanCode)
                ->lockForUpdate()
                ->first();

            if (! $voucher) {
                throw ValidationException::withMessages([
                    'code' => 'Kode voucher tidak ditemukan. Periksa kembali penulisan huruf dan tanda hubungnya.',
                ]);
            }

            if ($voucher->isExpired()) {
                throw ValidationException::withMessages([
                    'code' => 'Masa berlaku penukaran kode voucher ini sudah berakhir.',
                ]);
            }

            if (! $voucher->hasRemainingQuota()) {
                throw ValidationException::withMessages([
                    'code' => 'Kuota pemakaian kode voucher ini sudah habis.',
                ]);
            }

            /** @var User $user */
            $user = User::query()->lockForUpdate()->findOrFail($userId);

            $alreadyClaimedByUser = AuditLog::query()
                ->where('user_id', $user->id)
                ->where('action', 'REDEEM_VOUCHER')
                ->where('entity_type', 'VoucherCode')
                ->where('entity_id', $voucher->id)
                ->exists();

            if ($alreadyClaimedByUser) {
                throw ValidationException::withMessages([
                    'code' => 'Kode voucher ini sudah pernah digunakan pada akun Anda.',
                ]);
            }

            if ($voucher->is_lifetime) {
                $user->forceFill([
                    'is_vip_lifetime' => true,
                ])->save();
                $benefitText = 'VIP Selamanya';
            } else {
                $days = max(1, (int) ($voucher->duration_days ?? 30));
                $baseDate = ($user->vip_expires_at !== null && $user->vip_expires_at->isFuture())
                    ? $user->vip_expires_at->copy()
                    : now();
                $newExpiry = $baseDate->addDays($days);

                $user->forceFill([
                    'vip_expires_at' => $newExpiry,
                ])->save();
                $benefitText = 'VIP selama '.$days.' hari (aktif s.d. '.$newExpiry->format('d M Y').')';
            }

            $voucher->increment('used_count');

            AuditLogger::log(
                $user->id,
                'REDEEM_VOUCHER',
                'VoucherCode',
                $voucher->id,
                "Guru menukarkan kode voucher {$voucher->code} ({$voucher->label}) -> {$benefitText}."
            );

            return 'Selamat! Kode voucher "'.$voucher->code.'" berhasil diaktifkan ('.$benefitText.'). Fitur Tiru Format Excel Sekolah Otomatis kini terbuka!';
        });

        return back()->with('status', $statusMessage);
    }
}
