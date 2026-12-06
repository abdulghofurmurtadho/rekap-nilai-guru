<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        $userId = Auth::id();
        $subjects = Subject::ownedBy($userId)
            ->orderBy('name')
            ->paginate(25);

        return view('subjects.index', compact('subjects'));
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20'],
            'kkm' => ['required', 'numeric', 'min:0', 'max:100'],
            'rounding_mode' => ['required', Rule::in(['nearest_int', 'decimal_1', 'decimal_2'])],
        ], [
            'name.required' => 'Nama mata pelajaran wajib diisi.',
            'kkm.required' => 'Nilai KKM wajib diisi.',
            'kkm.min' => 'Nilai KKM minimal 0.',
            'kkm.max' => 'Nilai KKM maksimal 100.',
        ]);

        $subject = Subject::create([
            'user_id' => $userId,
            'name' => trim($validated['name']),
            'code' => filled($validated['code'] ?? null) ? strtoupper(trim($validated['code'])) : null,
            'kkm' => round((float) $validated['kkm'], 2),
            'rounding_mode' => $validated['rounding_mode'],
        ]);

        AuditLogger::log(
            $userId,
            'CREATE_SUBJECT',
            'Subject',
            $subject->id,
            "Menambahkan mata pelajaran {$subject->name} (KKM {$subject->kkm}, mode {$subject->rounding_mode})."
        );

        return redirect()->route('subjects.index')
            ->with('status', "Mata pelajaran {$subject->name} berhasil ditambahkan.");
    }

    public function update(Request $request, int $subject): RedirectResponse
    {
        $userId = Auth::id();
        $record = Subject::ownedBy($userId)->findOrFail($subject);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20'],
            'kkm' => ['required', 'numeric', 'min:0', 'max:100'],
            'rounding_mode' => ['required', Rule::in(['nearest_int', 'decimal_1', 'decimal_2'])],
        ]);

        $record->update([
            'name' => trim($validated['name']),
            'code' => filled($validated['code'] ?? null) ? strtoupper(trim($validated['code'])) : null,
            'kkm' => round((float) $validated['kkm'], 2),
            'rounding_mode' => $validated['rounding_mode'],
        ]);

        AuditLogger::log(
            $userId,
            'UPDATE_SUBJECT',
            'Subject',
            $record->id,
            "Memperbarui mata pelajaran {$record->name} (KKM {$record->kkm}, mode {$record->rounding_mode})."
        );

        return redirect()->route('subjects.index')
            ->with('status', "Mata pelajaran {$record->name} berhasil diperbarui.");
    }

    public function destroy(int $subject): RedirectResponse
    {
        $userId = Auth::id();
        $record = Subject::ownedBy($userId)->findOrFail($subject);
        $name = $record->name;

        $record->delete();

        AuditLogger::log(
            $userId,
            'DELETE_SUBJECT',
            'Subject',
            $record->id,
            "Memindahkan mata pelajaran {$name} ke Tong Sampah."
        );

        return redirect()->route('subjects.index')
            ->with('status', "Mata pelajaran {$name} dipindahkan ke Tong Sampah.");
    }
}
