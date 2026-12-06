<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PasswordResetRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetTicketController extends Controller
{
    public function index(): View
    {
        $tickets = PasswordResetRequest::query()
            ->with(['user', 'resolver'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        $pendingCount = PasswordResetRequest::pending()->count();

        return view('admin.password-requests.index', [
            'tickets' => $tickets,
            'pendingCount' => $pendingCount,
        ]);
    }

    public function resolve(Request $request, int $ticket): RedirectResponse
    {
        $resetTicket = PasswordResetRequest::query()
            ->with('user')
            ->findOrFail($ticket);

        if ($resetTicket->status !== 'pending') {
            return redirect()->route('admin.password-requests.index')
                ->withErrors(['ticket' => 'Tiket permintaan reset sandi ini sudah diproses sebelumnya.']);
        }

        $targetUser = $resetTicket->user;
        if (! $targetUser || ! $targetUser->isTeacher()) {
            return redirect()->route('admin.password-requests.index')
                ->withErrors(['ticket' => 'Tiket ini tidak terhubung ke akun guru yang valid. Gunakan tombol Tolak untuk menutup tiket.']);
        }

        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'max:100'],
        ], [
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $plainPassword = $validated['new_password'];

        $targetUser->forceFill([
            'password' => Hash::make($plainPassword),
            'remember_token' => Str::random(60),
        ])->save();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $targetUser->id)->delete();
        }

        $resetTicket->update([
            'status' => 'completed',
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        AuditLogger::log(
            (int) Auth::id(),
            'ADMIN_RESOLVE_PASSWORD_RESET_TICKET',
            'PasswordResetRequest',
            $resetTicket->id,
            "Admin menyelesaikan tiket reset kata sandi #{$resetTicket->id} untuk akun guru {$targetUser->name} ({$targetUser->email})."
        );

        $waUrl = $resetTicket->formattedWhatsappUrl($plainPassword);

        return redirect()->route('admin.password-requests.index')
            ->with('status', 'Kata sandi baru untuk akun guru "'.$targetUser->name.'" berhasil disimpan. Silakan kirimkan ke WhatsApp guru menggunakan tombol di bawah.')
            ->with('wa_reset_link', $waUrl)
            ->with('wa_reset_name', $targetUser->name)
            ->with('wa_reset_email', $targetUser->email)
            ->with('wa_reset_password', $plainPassword)
            ->with('wa_reset_phone', $resetTicket->whatsapp_number);
    }

    public function reject(int $ticket): RedirectResponse
    {
        $resetTicket = PasswordResetRequest::query()->findOrFail($ticket);

        if ($resetTicket->status !== 'pending') {
            return redirect()->route('admin.password-requests.index')
                ->withErrors(['ticket' => 'Tiket ini sudah diproses sebelumnya.']);
        }

        $resetTicket->update([
            'status' => 'rejected',
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        AuditLogger::log(
            (int) Auth::id(),
            'ADMIN_REJECT_PASSWORD_RESET_TICKET',
            'PasswordResetRequest',
            $resetTicket->id,
            "Admin menolak tiket reset kata sandi #{$resetTicket->id} ({$resetTicket->email})."
        );

        return redirect()->route('admin.password-requests.index')
            ->with('status', 'Tiket permintaan reset sandi untuk "'.$resetTicket->email.'" telah ditolak.');
    }
}
