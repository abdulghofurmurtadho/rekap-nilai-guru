<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsTeacher
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Admin.',
            ]);
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.users.index');
        }

        if (! $user->isTeacher()) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk akun Guru.');
        }

        return $next($request);
    }
}
