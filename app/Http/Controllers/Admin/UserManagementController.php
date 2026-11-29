<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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

        return view('admin.users.index', [
            'teachers' => $teachers,
            'search' => $search,
            'totalTeachers' => $totalTeachers,
            'activeTeachers' => $activeTeachers,
            'inactiveTeachers' => $inactiveTeachers,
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
        ];

        if ($request->has('password_confirmation')) {
            $rules['password'][] = 'confirmed';
        }

        $validated = $request->validate($rules);

        $teacher = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => 'teacher',
            'is_active' => true,
            'school_name' => isset($validated['school_name']) && trim($validated['school_name']) !== ''
                ? trim($validated['school_name'])
                : null,
            'nip_nuptk' => isset($validated['nip_nuptk']) && trim($validated['nip_nuptk']) !== ''
                ? trim($validated['nip_nuptk'])
                : null,
        ]);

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

        $targetUser->update([
            'password' => Hash::make($validated['password']),
        ]);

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

        $targetUser->update([
            'is_active' => $newStatus,
        ]);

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
}
