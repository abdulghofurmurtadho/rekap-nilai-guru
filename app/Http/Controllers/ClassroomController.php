<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $userId = Auth::id();

        $academicYears = AcademicYear::ownedBy($userId)
            ->orderByDesc('is_active')
            ->orderByDesc('year_label')
            ->get();

        $activeAcademicYear = $academicYears->firstWhere('is_active', true);

        $selectedYearId = $request->query('academic_year_id');
        if ($selectedYearId === null && $activeAcademicYear) {
            $selectedYearId = (string) $activeAcademicYear->id;
        }

        $query = Classroom::ownedBy($userId)
            ->with('academicYear')
            ->withCount('students')
            ->orderBy('name');

        if ($selectedYearId !== null && $selectedYearId !== '' && $selectedYearId !== 'all') {
            $query->where('academic_year_id', (int) $selectedYearId);
        }

        $classes = $query->paginate(25)->withQueryString();

        return view('classes.index', compact(
            'classes',
            'academicYears',
            'activeAcademicYear',
            'selectedYearId',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'academic_year_id' => ['nullable', 'integer'],
        ], [
            'name.required' => 'Nama kelas wajib diisi (contoh: Kelas 7-A).',
        ]);

        if (! empty($validated['academic_year_id'])) {
            $academicYear = AcademicYear::ownedBy($userId)->findOrFail((int) $validated['academic_year_id']);
        } else {
            $academicYear = AcademicYear::ownedBy($userId)->where('is_active', true)->first();
        }

        if (! $academicYear) {
            return redirect()->route('academic-years.index')
                ->withErrors(['academic_year' => 'Silakan buat dan aktifkan Tahun Ajaran terlebih dahulu sebelum menambah kelas.']);
        }

        $classroom = Classroom::create([
            'user_id' => $userId,
            'academic_year_id' => $academicYear->id,
            'name' => trim($validated['name']),
        ]);

        AuditLogger::log(
            $userId,
            'CREATE_CLASS',
            'Classroom',
            $classroom->id,
            "Menambahkan kelas {$classroom->name} pada Tahun Ajaran {$academicYear->year_label} ({$academicYear->semester})."
        );

        return redirect()->route('classes.index')
            ->with('status', "Kelas {$classroom->name} berhasil ditambahkan.");
    }

    public function update(Request $request, int $classroom): RedirectResponse
    {
        $userId = Auth::id();
        $record = Classroom::ownedBy($userId)->findOrFail($classroom);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'academic_year_id' => ['required', 'integer'],
        ]);

        $academicYear = AcademicYear::ownedBy($userId)->findOrFail((int) $validated['academic_year_id']);

        $record->update([
            'name' => trim($validated['name']),
            'academic_year_id' => $academicYear->id,
        ]);

        AuditLogger::log(
            $userId,
            'UPDATE_CLASS',
            'Classroom',
            $record->id,
            "Memperbarui kelas menjadi {$record->name}."
        );

        return redirect()->route('classes.index')
            ->with('status', "Kelas {$record->name} berhasil diperbarui.");
    }

    public function destroy(int $classroom): RedirectResponse
    {
        $userId = Auth::id();
        $record = Classroom::ownedBy($userId)->findOrFail($classroom);
        $name = $record->name;

        $record->delete();

        AuditLogger::log(
            $userId,
            'DELETE_CLASS',
            'Classroom',
            $record->id,
            "Memindahkan kelas {$name} ke Tong Sampah."
        );

        return redirect()->route('classes.index')
            ->with('status', "Kelas {$name} dipindahkan ke Tong Sampah dan dapat dipulihkan kapan saja.");
    }
}
