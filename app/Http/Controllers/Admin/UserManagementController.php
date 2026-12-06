<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $teachersQuery = User::query()
            ->where('role', 'teacher')
            ->orderByDesc('created_at')
            ->orderBy('name');

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $teachersQuery->where(function ($query) use ($escaped): void {
                $query->where('name', 'like', '%'.$escaped.'%')
                    ->orWhere('email', 'like', '%'.$escaped.'%')
                    ->orWhere('school_name', 'like', '%'.$escaped.'%');
            });
        }

        $teachers = $teachersQuery->get();

        $totalTeachers = User::query()->where('role', 'teacher')->count();
        $activeTeachers = User::query()->where('role', 'teacher')->where('is_active', true)->count();
        $inactiveTeachers = User::query()->where('role', 'teacher')->where('is_active', false)->count();
        $vipTeachers = User::query()
            ->where('role', 'teacher')
            ->where(function ($q): void {
                $q->where('is_vip_lifetime', true)
                    ->orWhere('vip_expires_at', '>', now());
            })
            ->count();

        return view('admin.users.index', [
            'teachers' => $teachers,
            'search' => $search,
            'totalTeachers' => $totalTeachers,
            'activeTeachers' => $activeTeachers,
            'inactiveTeachers' => $inactiveTeachers,
            'vipTeachers' => $vipTeachers,
            'vipModeEnabled' => SystemSetting::isVipModeEnabled(),
            'allowPublicRegistration' => SystemSetting::isPublicRegistrationAllowed(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'school_name' => ['nullable', 'string', 'max:150'],
            'nip_nuptk' => ['nullable', 'string', 'max:50'],
            'vip_mode' => ['nullable', 'string', Rule::in(['none', 'days_30', 'days_180', 'lifetime'])],
        ];

        if ($request->has('password_confirmation')) {
            $rules['password'][] = 'confirmed';
        }

        $validated = $request->validate($rules);

        $vipMode = $validated['vip_mode'] ?? 'none';
        $isVipLifetime = $vipMode === 'lifetime';
        $vipExpiresAt = match ($vipMode) {
            'days_30' => now()->addDays(30),
            'days_180' => now()->addDays(180),
            default => null,
        };

        $teacher = new User();
        $teacher->forceFill([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => 'teacher',
            'is_active' => true,
            'is_vip_lifetime' => $isVipLifetime,
            'vip_expires_at' => $vipExpiresAt,
            'school_name' => isset($validated['school_name']) && trim($validated['school_name']) !== ''
                ? trim($validated['school_name'])
                : null,
            'nip_nuptk' => isset($validated['nip_nuptk']) && trim($validated['nip_nuptk']) !== ''
                ? trim($validated['nip_nuptk'])
                : null,
        ]);
        $teacher->save();

        AuditLogger::log(
            (int) Auth::id(),
            'ADMIN_CREATE_TEACHER',
            'User',
            $teacher->id,
            "Admin membuat akun guru baru: {$teacher->name} ({$teacher->email})."
        );

        return redirect()->route('admin.users.index')
            ->with('status', 'Akun guru "'.$teacher->name.'" berhasil dibuat.');
    }

    public function resetPassword(Request $request, int $user): RedirectResponse
    {
        $targetUser = User::query()->where('role', 'teacher')->findOrFail($user);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $targetUser->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $targetUser->id)->delete();
        }

        AuditLogger::log(
            (int) Auth::id(),
            'ADMIN_RESET_TEACHER_PASSWORD',
            'User',
            $targetUser->id,
            "Admin mereset password akun guru: {$targetUser->name} ({$targetUser->email})."
        );

        return redirect()->route('admin.users.index')
            ->with('status', 'Password untuk akun guru "'.$targetUser->name.'" berhasil direset.');
    }

    public function toggleActive(Request $request, int $user): RedirectResponse
    {
        $targetUser = User::query()->findOrFail($user);

        if ($targetUser->id === (int) Auth::id() || $targetUser->isAdmin()) {
            return redirect()->route('admin.users.index')
                ->withErrors(['user' => 'Akun Administrator tidak dapat dinonaktifkan.']);
        }

        $newStatus = ! (bool) $targetUser->is_active;

        $updateData = ['is_active' => $newStatus];
        if (! $newStatus) {
            $updateData['remember_token'] = Str::random(60);
        }

        $targetUser->forceFill($updateData)->save();

        if (! $newStatus && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $targetUser->id)->delete();
        }

        $statusLabel = $newStatus ? 'diaktifkan kembali' : 'dinonaktifkan';

        AuditLogger::log(
            (int) Auth::id(),
            'ADMIN_TOGGLE_TEACHER_STATUS',
            'User',
            $targetUser->id,
            "Admin mengubah status akun guru {$targetUser->name} ({$targetUser->email}) menjadi {$statusLabel}."
        );

        return redirect()->route('admin.users.index')
            ->with('status', 'Akun guru "'.$targetUser->name.'" berhasil '.$statusLabel.'.');
    }

    public function updateVip(Request $request, int $user): RedirectResponse
    {
        $targetUser = User::query()->where('role', 'teacher')->findOrFail($user);

        $validated = $request->validate([
            'vip_action' => ['required', 'string', Rule::in(['lifetime', 'add_30_days', 'add_180_days', 'revoke'])],
        ]);

        $action = $validated['vip_action'];

        if ($action === 'lifetime') {
            $targetUser->forceFill([
                'is_vip_lifetime' => true,
                'vip_expires_at' => null,
            ])->save();
            $msg = 'Status VIP Selamanya berhasil diaktifkan untuk "'.$targetUser->name.'".';
        } elseif ($action === 'add_30_days' || $action === 'add_180_days') {
            $days = $action === 'add_180_days' ? 180 : 30;
            $baseDate = ($targetUser->vip_expires_at !== null && $targetUser->vip_expires_at->isFuture())
                ? $targetUser->vip_expires_at->copy()
                : now();

            $targetUser->forceFill([
                'is_vip_lifetime' => false,
                'vip_expires_at' => $baseDate->addDays($days),
            ])->save();
            $msg = 'Status VIP akun "'.$targetUser->name.'" berhasil ditambah '.$days.' hari (s.d. '.$targetUser->fresh()->vip_expires_at->format('d M Y').').';
        } else {
            $targetUser->forceFill([
                'is_vip_lifetime' => false,
                'vip_expires_at' => null,
            ])->save();
            $msg = 'Status VIP akun "'.$targetUser->name.'" telah dicabut (kembali ke Akun Gratis).';
        }

        AuditLogger::log(
            (int) Auth::id(),
            'ADMIN_UPDATE_TEACHER_VIP',
            'User',
            $targetUser->id,
            "Admin memperbarui status VIP guru {$targetUser->name} ({$targetUser->email}): {$action}."
        );

        return redirect()->route('admin.users.index')->with('status', $msg);
    }

    public function toggleVipMode(): RedirectResponse
    {
        $current = SystemSetting::isVipModeEnabled();
        $next = ! $current;

        SystemSetting::setVipModeEnabled($next);

        $modeLabel = $next
            ? 'DIAKTIFKAN (Fitur Template Sekolah Khusus Akun VIP & Kode Voucher Ditampilkan)'
            : 'DINONAKTIFKAN / Mode Perkenalan (Semua Fitur Gratis untuk Semua Guru & Tampilan VIP Disembunyikan)';

        AuditLogger::log(
            (int) Auth::id(),
            'ADMIN_TOGGLE_VIP_MODE',
            'SystemSetting',
            null,
            "Admin mengubah sakelar global Mode Berbayar (VIP) menjadi: {$modeLabel}."
        );

        return redirect()->route('admin.users.index')
            ->with('status', 'Status Mode Berbayar (VIP) berhasil '.$modeLabel.'.');
    }

    public function togglePublicRegistration(): RedirectResponse
    {
        $current = SystemSetting::isPublicRegistrationAllowed();
        $next = ! $current;

        SystemSetting::setPublicRegistrationAllowed($next);

        $label = $next
            ? 'DIBUKA (Guru baru dapat mendaftar akun secara mandiri di halaman /register)'
            : 'DITUTUP SEMENTARA (Hanya Admin yang dapat menambahkan akun guru baru)';

        AuditLogger::log(
            (int) Auth::id(),
            'ADMIN_TOGGLE_PUBLIC_REGISTRATION',
            'SystemSetting',
            null,
            "Admin mengubah sakelar pendaftaran akun guru mandiri menjadi: {$label}."
        );

        return redirect()->route('admin.users.index')
            ->with('status', 'Pendaftaran Akun Guru Mandiri berhasil '.$label.'.');
    }
}
