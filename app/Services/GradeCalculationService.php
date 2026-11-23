<?php

namespace App\Services;

use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\GradeSummary;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Subject;
use Illuminate\Support\Collection;

class GradeCalculationService
{
    /**
     * Menghitung nilai akhir dan status KKM untuk 1 siswa berdasarkan komponen aktif.
     *
     * @param  Collection<int, AssessmentComponent>  $components
     * @param  array<int, float|string|null>  $scoresByComponentId
     * @return array{final_score: ?float, status: string}
     */
    public function calculateStudentResult(
        Collection $components,
        array $scoresByComponentId,
        float $kkm,
        string $roundingMode
    ): array {
        if ($components->isEmpty()) {
            return ['final_score' => null, 'status' => 'BELUM_LENGKAP'];
        }

        $totalWeight = round((float) $components->sum(fn ($c) => (float) $c->weight_percentage), 2);
        if (abs($totalWeight - 100.0) > 0.01) {
            return ['final_score' => null, 'status' => 'BELUM_LENGKAP'];
        }

        $rawFinal = 0.0;

        foreach ($components as $component) {
            $componentId = $component->id;
            if (! array_key_exists($componentId, $scoresByComponentId)) {
                return ['final_score' => null, 'status' => 'BELUM_LENGKAP'];
            }

            $scoreValue = $scoresByComponentId[$componentId];
            // Penting: NULL atau string kosong berarti belum dinilai (bukan 0)
            if ($scoreValue === null || $scoreValue === '') {
                return ['final_score' => null, 'status' => 'BELUM_LENGKAP'];
            }

            $numericScore = (float) $scoreValue;
            $weight = (float) $component->weight_percentage;
            $rawFinal += $numericScore * ($weight / 100.0);
        }

        $finalScore = $this->applyRounding($rawFinal, $roundingMode);
        $status = $finalScore >= $kkm ? 'TUNTAS' : 'REMEDIAL';

        return [
            'final_score' => $finalScore,
            'status' => $status,
        ];
    }

    public function applyRounding(float $rawScore, string $roundingMode): float
    {
        return match ($roundingMode) {
            'nearest_int' => round($rawScore, 0, PHP_ROUND_HALF_UP),
            'decimal_1' => round($rawScore, 1, PHP_ROUND_HALF_UP),
            default => round($rawScore, 2, PHP_ROUND_HALF_UP),
        };
    }

    /**
     * Menghitung ulang dan menyimpan snapshot grade_summaries untuk seluruh siswa di (kelas, mapel).
     *
     * @return array{
     *     summaries: array<int, array{final_score: ?float, status: string}>,
     *     stats: array<string, mixed>
     * }
     */
    public function recalculateForClassSubject(int $userId, Classroom $classroom, Subject $subject): array
    {
        $components = AssessmentComponent::ownedBy($userId)
            ->where('class_id', $classroom->id)
            ->where('subject_id', $subject->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $students = Student::ownedBy($userId)
            ->where('class_id', $classroom->id)
            ->orderBy('full_name')
            ->get();

        $studentIds = $students->pluck('id')->all();
        $componentIds = $components->pluck('id')->all();

        $scores = StudentScore::ownedBy($userId)
            ->whereIn('student_id', $studentIds)
            ->whereIn('component_id', $componentIds)
            ->get()
            ->groupBy('student_id');

        $kkm = (float) $subject->kkm;
        $roundingMode = (string) $subject->rounding_mode;
        $summariesMap = [];

        foreach ($students as $student) {
            $studentScores = $scores->get($student->id, collect());
            $scoreByComp = [];
            foreach ($studentScores as $scoreRow) {
                $scoreByComp[$scoreRow->component_id] = $scoreRow->score !== null ? (float) $scoreRow->score : null;
            }

            $result = $this->calculateStudentResult($components, $scoreByComp, $kkm, $roundingMode);

            GradeSummary::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'subject_id' => $subject->id,
                    'academic_year_id' => $classroom->academic_year_id,
                ],
                [
                    'user_id' => $userId,
                    'final_score' => $result['final_score'],
                    'status' => $result['status'],
                    'calculated_at' => now(),
                ]
            );

            $summariesMap[$student->id] = $result;
        }

        return [
            'summaries' => $summariesMap,
            'stats' => $this->computeClassStats($summariesMap),
        ];
    }

    /**
     * Menghitung ringkasan statistik kelas dari daftar summary siswa.
     *
     * @param  array<int, array{final_score: ?float, status: string}>  $summariesMap
     * @return array{
     *     total_students: int,
     *     graded_count: int,
     *     average: ?float,
     *     highest: ?float,
     *     lowest: ?float,
     *     tuntas_count: int,
     *     remedial_count: int,
     *     incomplete_count: int,
     *     tuntas_percentage: float
     * }
     */
    public function computeClassStats(array $summariesMap): array
    {
        $totalStudents = count($summariesMap);
        $validScores = [];
        $tuntasCount = 0;
        $remedialCount = 0;
        $incompleteCount = 0;

        foreach ($summariesMap as $item) {
            if ($item['status'] === 'TUNTAS') {
                $tuntasCount++;
            } elseif ($item['status'] === 'REMEDIAL') {
                $remedialCount++;
            } else {
                $incompleteCount++;
            }

            if ($item['final_score'] !== null) {
                $validScores[] = (float) $item['final_score'];
            }
        }

        $gradedCount = count($validScores);
        $average = $gradedCount > 0 ? round(array_sum($validScores) / $gradedCount, 2) : null;
        $highest = $gradedCount > 0 ? round(max($validScores), 2) : null;
        $lowest = $gradedCount > 0 ? round(min($validScores), 2) : null;
        $tuntasPercentage = $gradedCount > 0 ? round(($tuntasCount / $gradedCount) * 100, 1) : 0.0;

        return [
            'total_students' => $totalStudents,
            'graded_count' => $gradedCount,
            'average' => $average,
            'highest' => $highest,
            'lowest' => $lowest,
            'tuntas_count' => $tuntasCount,
            'remedial_count' => $remedialCount,
            'incomplete_count' => $incompleteCount,
            'tuntas_percentage' => $tuntasPercentage,
        ];
    }
}
