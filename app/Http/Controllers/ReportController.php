<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SchoolExcelTemplate;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\GradeExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly GradeExportService $exportService,
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $userId = $user->id;

        $academicYears = AcademicYear::ownedBy($userId)
            ->orderByDesc('is_active')
            ->orderByDesc('year_label')
            ->get();

        $activeYear = $academicYears->firstWhere('is_active', true) ?? $academicYears->first();
        $selectedYearId = $request->query('academic_year_id', $activeYear ? (string) $activeYear->id : '');

        $classesQuery = Classroom::ownedBy($userId)->orderBy('name');
        if ($selectedYearId !== '') {
            $classesQuery->where('academic_year_id', (int) $selectedYearId);
        }
        $classes = $classesQuery->get();

        $subjects = Subject::ownedBy($userId)->orderBy('name')->get();

        $selectedClassId = $request->query('class_id');
        if ($selectedClassId === null || ! $classes->contains('id', (int) $selectedClassId)) {
            $selectedClassId = $classes->isNotEmpty() ? (string) $classes->first()->id : '';
        }

        $selectedSubjectId = $request->query('subject_id');
        if ($selectedSubjectId === null || ! $subjects->contains('id', (int) $selectedSubjectId)) {
            $selectedSubjectId = $subjects->isNotEmpty() ? (string) $subjects->first()->id : '';
        }

        $selectedClass = $classes->firstWhere('id', (int) $selectedClassId);
        $selectedSubject = $subjects->firstWhere('id', (int) $selectedSubjectId);

        $topicSummary = mb_substr(trim((string) $request->query('topic', '')), 0, 300);

        $report = null;
        if ($selectedClass && $selectedSubject) {
            $report = $this->exportService->buildReportData($user, $selectedClass, $selectedSubject, $topicSummary);
        }

        $schoolTemplates = SchoolExcelTemplate::ownedBy($userId)
            ->orderBy('name')
            ->get();

        return view('reports.index', compact(
            'academicYears',
            'selectedYearId',
            'classes',
            'subjects',
            'selectedClass',
            'selectedSubject',
            'topicSummary',
            'report',
            'schoolTemplates',
        ));
    }

    public function exportExcel(Request $request): Response
    {
        $user = Auth::user();
        $classroom = Classroom::ownedBy($user->id)->findOrFail((int) $request->query('class_id'));
        $subject = Subject::ownedBy($user->id)->findOrFail((int) $request->query('subject_id'));
        $topicSummary = mb_substr(trim((string) $request->query('topic', '')), 0, 300);

        $content = $this->exportService->exportXlsx($user, $classroom, $subject, $topicSummary);

        AuditLogger::log(
            $user->id,
            'EXPORT_EXCEL',
            'Classroom',
            $classroom->id,
            "Mengekspor rekap nilai Excel (.xlsx) untuk {$classroom->name} - {$subject->name}."
        );

        $filename = 'rekap_nilai_'.Str::slug($classroom->name.'_'.$subject->name, '_').'.xlsx';

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function exportCsv(Request $request): Response
    {
        $user = Auth::user();
        $classroom = Classroom::ownedBy($user->id)->findOrFail((int) $request->query('class_id'));
        $subject = Subject::ownedBy($user->id)->findOrFail((int) $request->query('subject_id'));
        $topicSummary = mb_substr(trim((string) $request->query('topic', '')), 0, 300);

        $content = $this->exportService->exportCsv($user, $classroom, $subject, $topicSummary);

        AuditLogger::log(
            $user->id,
            'EXPORT_CSV',
            'Classroom',
            $classroom->id,
            "Mengekspor rekap nilai CSV (.csv) untuk {$classroom->name} - {$subject->name}."
        );

        $filename = 'rekap_nilai_'.Str::slug($classroom->name.'_'.$subject->name, '_').'.csv';

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function printView(Request $request): View
    {
        $user = Auth::user();
        $classroom = Classroom::ownedBy($user->id)->findOrFail((int) $request->query('class_id'));
        $subject = Subject::ownedBy($user->id)->findOrFail((int) $request->query('subject_id'));
        $paper = in_array($request->query('paper'), ['A4', 'F4'], true) ? $request->query('paper') : 'A4';
        $topicSummary = mb_substr(trim((string) $request->query('topic', '')), 0, 300);

        $report = $this->exportService->buildReportData($user, $classroom, $subject, $topicSummary);

        AuditLogger::log(
            $user->id,
            'PRINT_REPORT',
            'Classroom',
            $classroom->id,
            "Membuka tampilan cetak ({$paper}) rekap nilai {$classroom->name} - {$subject->name}."
        );

        return view('reports.print', array_merge($report, ['paper' => $paper]));
    }
}
