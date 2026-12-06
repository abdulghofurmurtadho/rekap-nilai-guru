<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(): View
    {
        $userId = Auth::id();
        $academicYears = AcademicYear::ownedBy($userId)
            ->withCount('classes')
            ->orderByDesc('is_active')
            ->orderByDesc('year_label')
            ->orderBy('semester')
            ->get();

        return view('academic-years.index', compact('academicYears'));
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'year_label' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'year_label.required' => 'Tahun ajaran wajib diisi (contoh: 2026/2027).',
            'semester.required' => 'Semester wajib dipilih.',
        ]);

        $setActive = $request->boolean('is_active')
            || ! AcademicYear::ownedBy($userId)->where('is_active', true)->exists();

        DB::transaction(function () use ($userId, $validated, $setActive): void {
            if ($setActive) {
                AcademicYear::ownedBy($userId)->update(['is_active' => false]);
            }

            $academicYear = AcademicYear::create([
                'user_id' => $userId,
                'year_label' => trim($validated['year_label']),
                'semester' => $validated['semester'],
                'is_active' => $setActive,
            ]);

            AuditLogger::log(
                $userId,
                'CREATE_ACADEMIC_YEAR',
                'AcademicYear',
                $academicYear->id,
                "Menambahkan Tahun Ajaran {$academicYear->year_label} ({$academicYear->semester})".($setActive ? ' sebagai aktif.' : '.')
            );
        });

        return redirect()->route('academic-years.index')
            ->with('status', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function update(Request $request, int $academicYear): RedirectResponse
    {
        $userId = Auth::id();
        $record = AcademicYear::ownedBy($userId)->findOrFail($academicYear);

        $validated = $request->validate([
            'year_label' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
        ]);

        $record->update([
            'year_label' => trim($validated['year_label']),
            'semester' => $validated['semester'],
        ]);

        AuditLogger::log(
            $userId,
            'UPDATE_ACADEMIC_YEAR',
            'AcademicYear',
            $record->id,
            "Memperbarui Tahun Ajaran menjadi {$record->year_label} ({$record->semester})."
        );

        return redirect()->route('academic-years.index')
            ->with('status', 'Tahun ajaran berhasil diperbarui.');
    }

    public function activate(int $academicYear): RedirectResponse
    {
        $userId = Auth::id();
        $record = AcademicYear::ownedBy($userId)->findOrFail($academicYear);

        DB::transaction(function () use ($userId, $record): void {
            AcademicYear::ownedBy($userId)->update(['is_active' => false]);
            $record->update(['is_active' => true]);

            AuditLogger::log(
                $userId,
                'ACTIVATE_ACADEMIC_YEAR',
                'AcademicYear',
                $record->id,
                "Mengaktifkan Tahun Ajaran {$record->year_label} ({$record->semester})."
            );
        });

        return redirect()->route('academic-years.index')
            ->with('status', "Tahun Ajaran {$record->year_label} ({$record->semester}) sekarang aktif.");
    }

    public function destroy(int $academicYear): RedirectResponse
    {
        $userId = Auth::id();
        $record = AcademicYear::ownedBy($userId)->findOrFail($academicYear);

        $label = "{$record->year_label} ({$record->semester})";
        $wasActive = $record->is_active;

        DB::transaction(function () use ($userId, $record, $label, $wasActive): void {
            if ($wasActive) {
                $record->update(['is_active' => false]);
            }
            $record->delete();

            AuditLogger::log(
                $userId,
                'DELETE_ACADEMIC_YEAR',
                'AcademicYear',
                $record->id,
                "Memindahkan Tahun Ajaran {$label} ke Tong Sampah."
            );
        });

        return redirect()->route('academic-years.index')
            ->with('status', "Tahun Ajaran {$label} dipindahkan ke Tong Sampah.");
    }
}
