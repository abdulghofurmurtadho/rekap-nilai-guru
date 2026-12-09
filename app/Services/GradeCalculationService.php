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
     * Menghitung nilai murni, nilai akhir (mempertimbangkan remedial bila ada), dan status KKM.
     *
     * @param  Collection<int, AssessmentComponent>  $components
     * @param  array<int, float|string|null>  $scoresByComponentId
     * @return array{
     *     original_score: ?float,
     *     remedial_score: ?float,
     *     remedial_rule: ?string,
     *     final_score: ?float,
     *     status: string,
     *     is_remedial_passed: bool
     * }
     */
    public function calculateStudentResult(
        Collection $components,
        array $scoresByComponentId,
        float $kkm,
        string $roundingMode,
        ?float $remedialScore = null,
        ?string $remedialRule = null
    ): array {
        if ($components->isEmpty()) {
            return $this->incompleteResult();
        }

        $totalWeight = round((float) $components->sum(fn ($c) => (float) $c->weight_percentage), 2);
        if (abs($totalWeight - 100.0) > 0.01) {
            return $this->incompleteResult();
        }

        $rawFinal = 0.0;

        foreach ($components as $component) {
            $componentId = $component->id;
            if (! array_key_exists($componentId, $scoresByComponentId)) {
                return $this->incompleteResult();
            }

            $scoreValue = $scoresByComponentId[$componentId];
            // Penting: NULL atau string kosong berarti belum dinilai (bukan 0)
            if ($scoreValue === null || $scoreValue === '') {
                return $this->incompleteResult();
            }

            $numericScore = (float) $scoreValue;
            $weight = (float) $component->weight_percentage;
            $rawFinal += $numericScore * ($weight / 100.0);
        }

        $originalScore = $this->applyRounding($rawFinal, $roundingMode);

        return $this->applyRemedial($originalScore, $remedialScore, $kkm, $remedialRule ?? 'cap_kkm', $roundingMode);
    }

    /**
     * Menerapkan aturan perhitungan nilai remedial tanpa menghapus bukti nilai murni.
     *
     * @return array{
     *     original_score: ?float,
     *     remedial_score: ?float,
     *     remedial_rule: ?string,
     *     final_score: ?float,
     *     status: string,
     *     is_remedial_passed: bool
     * }
     */
    public function applyRemedial(
        ?float $originalScore,
        ?float $remedialScore,
        float $kkm,
        string $rule,
        string $roundingMode
    ): array {
        if ($originalScore === null) {
            return $this->incompleteResult();
        }

        // Jika nilai murni sudah >= KKM, tidak perlu remedial
        if ($originalScore >= $kkm) {
            return [
                'original_score' => $originalScore,
                'remedial_score' => null,
                'remedial_rule' => null,
                'final_score' => $originalScore,
                'status' => 'TUNTAS',
                'is_remedial_passed' => false,
            ];
        }

        // Nilai murni < KKM dan belum ada nilai remedial
        if ($remedialScore === null) {
            return [
                'original_score' => $originalScore,
                'remedial_score' => null,
                'remedial_rule' => null,
                'final_score' => $originalScore,
                'status' => 'REMEDIAL',
                'is_remedial_passed' => false,
            ];
        }

        $cleanRule = in_array($rule, ['cap_kkm', 'highest'], true) ? $rule : 'cap_kkm';
        $roundedRemedial = $this->applyRounding($remedialScore, $roundingMode);

        if ($cleanRule === 'highest') {
            $finalScore = max($originalScore, $roundedRemedial);
        } else {
            // cap_kkm: jika remedial >= KKM -> mentok tepat di KKM; jika masih < KKM -> ambil yang lebih tinggi
            $finalScore = $roundedRemedial >= $kkm
                ? $this->applyRounding($kkm, $roundingMode)
                : max($originalScore, $roundedRemedial);
        }

        $finalScore = $this->applyRounding($finalScore, $roundingMode);
        $passed = $finalScore >= $kkm;

        return [
            'original_score' => $originalScore,
            'remedial_score' => $roundedRemedial,
            'remedial_rule' => $cleanRule,
            'final_score' => $finalScore,
            'status' => $passed ? 'TUNTAS' : 'REMEDIAL',
            'is_remedial_passed' => $passed,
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
     *     summaries: array<int, array<string, mixed>>,
     *     stats: array<string, mixed>
     * }
     */
    public function recalculateForClassSubject(int $userId, Classroom $classroom, Subject $subject): array
    {
        if ((int) $classroom->user_id !== $userId || (int) $subject->user_id !== $userId) {
            abort(404);
        }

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

        $existingSummaries = GradeSummary::ownedBy($userId)
            ->whereIn('student_id', $studentIds)
            ->where('subject_id', $subject->id)
            ->where('academic_year_id', $classroom->academic_year_id)
            ->get()
            ->keyBy('student_id');

        $kkm = (float) $subject->kkm;
        $roundingMode = (string) $subject->rounding_mode;
        $defaultRule = (string) ($subject->remedial_rule ?? 'cap_kkm');
        $summariesMap = [];

        foreach ($students as $student) {
            $studentScores = $scores->get($student->id, collect());
            $scoreByComp = [];
            foreach ($studentScores as $scoreRow) {
                $scoreByComp[$scoreRow->component_id] = $scoreRow->score !== null ? (float) $scoreRow->score : null;
            }

            $existing = $existingSummaries->get($student->id);
            $existingRemedialScore = $existing && $existing->remedial_score !== null
                ? (float) $existing->remedial_score
                : null;
            $existingRemedialRule = $existing?->remedial_rule ?? $defaultRule;

            $result = $this->calculateStudentResult(
                $components,
                $scoreByComp,
                $kkm,
                $roundingMode,
                $existingRemedialScore,
                $existingRemedialRule
            );

            GradeSummary::updateOrCreate(
                [
                    'user_id' => $userId,
                    'student_id' => $student->id,
                    'subject_id' => $subject->id,
                    'academic_year_id' => $classroom->academic_year_id,
                ],
                [
                    'original_score' => $result['original_score'],
                    'remedial_score' => $result['remedial_score'],
                    'remedial_rule' => $result['remedial_rule'],
                    'final_score' => $result['final_score'],
                    'status' => $result['status'],
                    'is_remedial_passed' => $result['is_remedial_passed'],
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
     * @param  array<int, array<string, mixed>>  $summariesMap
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

    /**
     * @return array{
     *     original_score: ?float,
     *     remedial_score: ?float,
     *     remedial_rule: ?string,
     *     final_score: ?float,
     *     status: string,
     *     is_remedial_passed: bool
     * }
     */
    private function incompleteResult(): array
    {
        return [
            'original_score' => null,
            'remedial_score' => null,
            'remedial_rule' => null,
            'final_score' => null,
            'status' => 'BELUM_LENGKAP',
            'is_remedial_passed' => false,
        ];
    }
}
