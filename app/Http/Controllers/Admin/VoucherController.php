<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VoucherCode;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(): View
    {
        $vouchers = VoucherCode::query()
            ->with('creator')
            ->orderByDesc('created_at')
            ->get();

        return view('admin.vouchers.index', [
            'vouchers' => $vouchers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rawCode = strtoupper(trim((string) $request->input('code', '')));
        if ($rawCode === '') {
            $rawCode = 'VIP-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
            $request->merge(['code' => $rawCode]);
        } else {
            $request->merge(['code' => $rawCode]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:60', 'regex:/^[A-Z0-9\-_]+$/', 'unique:voucher_codes,code'],
            'label' => ['required', 'string', 'max:150'],
            'package_type' => ['required', 'string', Rule::in(['30_days', '180_days', 'lifetime', 'custom'])],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'max_uses' => ['required', 'integer', 'min:1', 'max:10000'],
            'expires_at' => ['nullable', 'date'],
        ], [
            'code.regex' => 'Kode voucher hanya boleh berisi huruf kapital, angka, tanda hubung (-), atau garis bawah (_).',
            'code.unique' => 'Kode voucher tersebut sudah ada. Gunakan kode lain.',
        ]);

        $packageType = $validated['package_type'];
        $isLifetime = $packageType === 'lifetime';
        $durationDays = match ($packageType) {
            '30_days' => 30,
            '180_days' => 180,
            'lifetime' => null,
            default => (int) ($validated['duration_days'] ?? 30),
        };

        $voucher = VoucherCode::create([
            'code' => $validated['code'],
            'label' => trim($validated['label']),
            'duration_days' => $durationDays,
            'is_lifetime' => $isLifetime,
            'max_uses' => (int) $validated['max_uses'],
            'used_count' => 0,
            'expires_at' => ! empty($validated['expires_at']) ? $validated['expires_at'] : null,
            'created_by' => Auth::id(),
        ]);

        AuditLogger::log(
            (int) Auth::id(),
            'ADMIN_CREATE_VOUCHER',
            'VoucherCode',
            $voucher->id,
            "Admin membuat kode voucher VIP: {$voucher->code} ({$voucher->label}, kuota {$voucher->max_uses})."
        );

        return redirect()->route('admin.vouchers.index')
            ->with('status', 'Kode voucher "'.$voucher->code.'" berhasil dibuat.');
    }

    public function destroy(int $voucher): RedirectResponse
    {
        $voucherModel = VoucherCode::query()->findOrFail($voucher);
        $code = $voucherModel->code;
        $id = $voucherModel->id;

        $voucherModel->delete();

        AuditLogger::log(
            (int) Auth::id(),
            'ADMIN_DELETE_VOUCHER',
            'VoucherCode',
            $id,
            "Admin menghapus kode voucher VIP: {$code}."
        );

        return redirect()->route('admin.vouchers.index')
            ->with('status', 'Kode voucher "'.$code.'" berhasil dihapus.');
    }
}
