<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\GradeSummary;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\GradeCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class GradeController extends Controller
{
    public function __construct(
        private readonly GradeCalculationService $gradeService,
    ) {}

    public function index(Request $request): View
    {
        $userId = Auth::id();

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

        $statusFilter = $request->query('status', 'all');

        $selectedClass = $classes->firstWhere('id', (int) $selectedClassId);
        $selectedSubject = $subjects->firstWhere('id', (int) $selectedSubjectId);

        $components = collect();
        $totalWeight = 0.0;
        $weightValid = false;
        $students = collect();
        $scoreMatrix = [];
        $summariesMap = [];
        $stats = $this->gradeService->computeClassStats([]);

        if ($selectedClass && $selectedSubject) {
            $components = AssessmentComponent::ownedBy($userId)
                ->where('class_id', $selectedClass->id)
                ->where('subject_id', $selectedSubject->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $totalWeight = round((float) $components->sum(fn ($c) => (float) $c->weight_percentage), 2);
            $weightValid = $components->isNotEmpty() && abs($totalWeight - 100.0) <= 0.01;

            $allStudents = Student::ownedBy($userId)
                ->where('class_id', $selectedClass->id)
                ->orderBy('full_name')
                ->get();

            $studentIds = $allStudents->pluck('id')->all();
            $componentIds = $components->pluck('id')->all();

            $scores = StudentScore::ownedBy($userId)
                ->whereIn('student_id', $studentIds)
                ->whereIn('component_id', $componentIds)
                ->get();

            foreach ($scores as $scoreRow) {
                $scoreMatrix[$scoreRow->student_id][$scoreRow->component_id] = $scoreRow->score !== null
                    ? (float) $scoreRow->score
                    : null;
            }

            $existingSummaries = GradeSummary::ownedBy($userId)
                ->whereIn('student_id', $studentIds)
                ->where('subject_id', $selectedSubject->id)
                ->where('academic_year_id', $selectedClass->academic_year_id)
                ->get()
                ->keyBy('student_id');

            foreach ($allStudents as $student) {
                $summary = $existingSummaries->get($student->id);
                if ($summary) {
                    $summariesMap[$student->id] = [
                        'final_score' => $summary->final_score !== null ? (float) $summary->final_score : null,
                        'status' => $summary->status,
                    ];
                } else {
                    $summariesMap[$student->id] = $this->gradeService->calculateStudentResult(
                        $components,
                        $scoreMatrix[$student->id] ?? [],
                        (float) $selectedSubject->kkm,
                        (string) $selectedSubject->rounding_mode
                    );
                }
            }

            $stats = $this->gradeService->computeClassStats($summariesMap);

            // Terapkan filter cepat (Semua / Remedial / Belum Lengkap)
            $students = $allStudents->filter(function (Student $student) use ($statusFilter, $summariesMap): bool {
                $status = $summariesMap[$student->id]['status'] ?? 'BELUM_LENGKAP';
                if ($statusFilter === 'remedial') {
                    return $status === 'REMEDIAL';
                }
                if ($statusFilter === 'incomplete') {
                    return $status === 'BELUM_LENGKAP';
                }

                return true;
            })->values();
        }

        return view('grades.index', compact(
            'academicYears',
            'selectedYearId',
            'classes',
            'subjects',
            'selectedClass',
            'selectedSubject',
            'statusFilter',
            'components',
            'totalWeight',
            'weightValid',
            'students',
            'scoreMatrix',
            'summariesMap',
            'stats',
        ));
    }

    public function saveScores(Request $request): JsonResponse
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'class_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'scores' => ['required', 'array'],
        ]);

        $classroom = Classroom::ownedBy($userId)->findOrFail((int) $validated['class_id']);
        $subject = Subject::ownedBy($userId)->findOrFail((int) $validated['subject_id']);

        $components = AssessmentComponent::ownedBy($userId)
            ->where('class_id', $classroom->id)
            ->where('subject_id', $subject->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $totalWeight = round((float) $components->sum(fn ($c) => (float) $c->weight_percentage), 2);
        if ($components->isEmpty() || abs($totalWeight - 100.0) > 0.01) {
            return response()->json([
                'success' => false,
                'message' => "Finalisasi nilai diblokir: total bobot komponen saat ini {$totalWeight}% (harus tepat 100%). Silakan lengkapi pengaturan bobot terlebih dahulu.",
            ], 422);
        }

        $allowedStudentIds = Student::ownedBy($userId)
            ->where('class_id', $classroom->id)
            ->pluck('id')
            ->flip()
            ->all();

        $allowedComponentIds = $components->pluck('id')->flip()->all();

        // Validasi rentang nilai 0..100 secara ketat sebelum membuka transaksi
        $normalizedEntries = [];
        foreach ($validated['scores'] as $studentIdKey => $componentScores) {
            $studentId = (int) $studentIdKey;
            if (! isset($allowedStudentIds[$studentId]) || ! is_array($componentScores)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data siswa tidak valid atau bukan milik kelas ini.',
                ], 422);
            }

            foreach ($componentScores as $componentIdKey => $rawValue) {
                $componentId = (int) $componentIdKey;
                if (! isset($allowedComponentIds[$componentId])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Komponen penilaian tidak valid untuk kelas dan mapel ini.',
                    ], 422);
                }

                if ($rawValue === null || $rawValue === '') {
                    $normalizedEntries[] = [
                        'student_id' => $studentId,
                        'component_id' => $componentId,
                        'score' => null,
                    ];

                    continue;
                }

                if (! is_numeric($rawValue)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Nilai harus berupa angka yang valid antara 0 hingga 100.',
                    ], 422);
                }

                $num = (float) $rawValue;
                if ($num < 0.0 || $num > 100.0) {
                    return response()->json([
                        'success' => false,
                        'message' => "Nilai {$num} di luar rentang yang diizinkan (0 sampai 100).",
                    ], 422);
                }

                $normalizedEntries[] = [
                    'student_id' => $studentId,
                    'component_id' => $componentId,
                    'score' => round($num, 2),
                ];
            }
        }

        DB::beginTransaction();

        try {
            $updatedCount = 0;

            foreach ($normalizedEntries as $entry) {
                StudentScore::updateOrCreate(
                    [
                        'student_id' => $entry['student_id'],
                        'component_id' => $entry['component_id'],
                    ],
                    [
                        'user_id' => $userId,
                        'score' => $entry['score'],
                        'updated_by' => $userId,
                    ]
                );
                $updatedCount++;
            }

            $recalculated = $this->gradeService->recalculateForClassSubject($userId, $classroom, $subject);

            AuditLogger::log(
                $userId,
                'UPDATE_SCORE',
                'Classroom',
                $classroom->id,
                "Menyimpan {$updatedCount} sel nilai untuk {$classroom->name} - {$subject->name} (Tuntas: {$recalculated['stats']['tuntas_count']}, Remedial: {$recalculated['stats']['remedial_count']})."
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Berhasil menyimpan {$updatedCount} sel nilai untuk {$classroom->name} - {$subject->name}.",
                'summaries' => $recalculated['summaries'],
                'stats' => $recalculated['stats'],
            ]);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan ke server. Seluruh transaksi dibatalkan, draf lokal Anda tetap aman.',
            ], 500);
        }
    }
}
