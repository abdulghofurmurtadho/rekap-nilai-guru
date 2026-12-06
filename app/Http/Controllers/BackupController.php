<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backupService,
    ) {}

    public function index(): View
    {
        $user = Auth::user();
        $safetyCheckpoints = $this->backupService->listSafetyCheckpoints($user);

        return view('backups.index', compact('user', 'safetyCheckpoints'));
    }

    public function download(): Response
    {
        $user = Auth::user();
        $snapshot = $this->backupService->createSnapshot($user);
        $json = (string) json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        AuditLogger::log(
            $user->id,
            'BACKUP_DATA',
            'User',
            $user->id,
            'Mengunduh file backup mandiri (.json) seluruh data akun guru.'
        );

        $filename = 'backup_rekapnilai_'.now()->format('Ymd_His').'.json';

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function restore(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $request->validate([
            'backup_file' => ['required', 'file', 'max:10240', 'extensions:json', 'mimes:json,txt'],
            'confirm_restore' => ['accepted'],
        ], [
            'backup_file.required' => 'Pilih file backup (.json) terlebih dahulu.',
            'backup_file.max' => 'Ukuran file backup maksimal 10 MB.',
            'backup_file.extensions' => 'File backup harus berekstensi .json.',
            'backup_file.mimes' => 'Tipe file backup tidak valid. Gunakan file .json hasil Unduh Backup.',
            'confirm_restore.accepted' => 'Anda wajib mencentang persetujuan konfirmasi sebelum melakukan restore.',
        ]);

        $rawContent = (string) file_get_contents($request->file('backup_file')->getRealPath());
        $payload = json_decode($rawContent, true, 16);

        $validationError = $this->backupService->validatePayload($payload);
        if ($validationError !== null) {
            return redirect()->route('backups.index')
                ->withErrors(['backup_file' => $validationError]);
        }

        try {
            $result = $this->backupService->restoreForUser($user, $payload);

            AuditLogger::log(
                $user->id,
                'RESTORE_BACKUP',
                'User',
                $user->id,
                "Memulihkan data dari backup ({$result['counts']['classes']} kelas, {$result['counts']['students']} siswa, {$result['counts']['student_scores']} nilai). Safety checkpoint: {$result['safety_file']}."
            );

            return redirect()->route('backups.index')
                ->with('status', "Restore berhasil! ({$result['counts']['classes']} kelas, {$result['counts']['subjects']} mapel, {$result['counts']['students']} siswa, {$result['counts']['student_scores']} nilai). Auto-safety backup sebelumnya disimpan sebagai {$result['safety_file']}.");
        } catch (Throwable $e) {
            return redirect()->route('backups.index')
                ->withErrors(['backup_file' => 'Gagal memulihkan backup. Seluruh transaksi dibatalkan dan data lama Anda tetap aman.']);
        }
    }

    public function downloadSafety(string $filename): Response
    {
        $user = Auth::user();
        $safeName = basename($filename);
        if (! preg_match('/^pre_restore_\d{8}_\d{6}_[a-f0-9]{6}\.json$/', $safeName)) {
            abort(404);
        }
        $relativePath = "safety_backups/user_{$user->id}/{$safeName}";

        if (! Storage::disk('local')->exists($relativePath)) {
            abort(404);
        }

        return response((string) Storage::disk('local')->get($relativePath), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$safeName}\"",
        ]);
    }
}
