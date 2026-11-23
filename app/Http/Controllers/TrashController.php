<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Subject;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TrashController extends Controller
{
    public function index(): View
    {
        $userId = Auth::id();

        $trashedClasses = Classroom::onlyTrashed()
            ->ownedBy($userId)
            ->with(['academicYear' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('deleted_at')
            ->get();

        $trashedSubjects = Subject::onlyTrashed()
            ->ownedBy($userId)
            ->orderByDesc('deleted_at')
            ->get();

        $trashedStudents = Student::onlyTrashed()
            ->ownedBy($userId)
            ->with(['classroom' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('deleted_at')
            ->get();

        $trashedAcademicYears = AcademicYear::onlyTrashed()
            ->ownedBy($userId)
            ->orderByDesc('deleted_at')
            ->get();

        return view('trash.index', compact(
            'trashedClasses',
            'trashedSubjects',
            'trashedStudents',
            'trashedAcademicYears',
        ));
    }

    public function restore(string $type, int $id): RedirectResponse
    {
        $userId = Auth::id();

        switch ($type) {
            case 'class':
                $record = Classroom::onlyTrashed()->ownedBy($userId)->findOrFail($id);
                $record->restore();
                AuditLogger::log($userId, 'RESTORE_CLASS', 'Classroom', $record->id, "Memulihkan kelas {$record->name} dari Tong Sampah.");

                return redirect()->route('trash.index')->with('status', "Kelas {$record->name} berhasil dipulihkan.");

            case 'subject':
                $record = Subject::onlyTrashed()->ownedBy($userId)->findOrFail($id);
                $record->restore();
                AuditLogger::log($userId, 'RESTORE_SUBJECT', 'Subject', $record->id, "Memulihkan mata pelajaran {$record->name} dari Tong Sampah.");

                return redirect()->route('trash.index')->with('status', "Mata pelajaran {$record->name} berhasil dipulihkan.");

            case 'student':
                $record = Student::onlyTrashed()->ownedBy($userId)->findOrFail($id);
                $record->restore();
                AuditLogger::log($userId, 'RESTORE_STUDENT', 'Student', $record->id, "Memulihkan siswa {$record->full_name} ({$record->student_code}) dari Tong Sampah.");

                return redirect()->route('trash.index')->with('status', "Siswa {$record->full_name} berhasil dipulihkan.");

            case 'academic-year':
                $record = AcademicYear::onlyTrashed()->ownedBy($userId)->findOrFail($id);
                $record->restore();
                AuditLogger::log($userId, 'RESTORE_ACADEMIC_YEAR', 'AcademicYear', $record->id, "Memulihkan Tahun Ajaran {$record->year_label} ({$record->semester}) dari Tong Sampah.");

                return redirect()->route('trash.index')->with('status', "Tahun Ajaran {$record->year_label} ({$record->semester}) berhasil dipulihkan.");

            default:
                abort(404);
        }
    }
}
