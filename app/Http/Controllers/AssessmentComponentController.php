<?php

namespace App\Http\Controllers;

use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\GradeCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class AssessmentComponentController extends Controller
{
    public function __construct(
        private readonly GradeCalculationService $gradeService,
    ) {}

    public function index(Request $request): View
    {
        $userId = Auth::id();

        $classes = Classroom::ownedBy($userId)
            ->with('academicYear')
            ->orderBy('name')
            ->get();

        $subjects = Subject::ownedBy($userId)
            ->orderBy('name')
            ->get();

        $selectedClassId = $request->query('class_id');
        if ($selectedClassId === null && $classes->isNotEmpty()) {
            $selectedClassId = (string) $classes->first()->id;
        }

        $selectedSubjectId = $request->query('subject_id');
        if ($selectedSubjectId === null && $subjects->isNotEmpty()) {
            $selectedSubjectId = (string) $subjects->first()->id;
        }

        $selectedClass = $classes->firstWhere('id', (int) $selectedClassId);
        $selectedSubject = $subjects->firstWhere('id', (int) $selectedSubjectId);

        $components = collect();
        $totalWeight = 0.0;

        if ($selectedClass && $selectedSubject) {
            $components = AssessmentComponent::ownedBy($userId)
                ->where('class_id', $selectedClass->id)
                ->where('subject_id', $selectedSubject->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $totalWeight = round((float) $components->sum(fn ($c) => (float) $c->weight_percentage), 2);
        }

        return view('components.index', compact(
            'classes',
            'subjects',
            'selectedClass',
            'selectedSubject',
            'components',
            'totalWeight',
        ));
    }

    public function saveBatch(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'class_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'components' => ['required', 'array', 'min:1'],
            'components.*.id' => ['nullable', 'integer'],
            'components.*.name' => ['required', 'string', 'max:100'],
            'components.*.weight_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ], [
            'components.required' => 'Minimal harus ada 1 komponen penilaian.',
            'components.*.name.required' => 'Nama komponen penilaian wajib diisi.',
            'components.*.weight_percentage.required' => 'Bobot persentase wajib diisi.',
            'components.*.weight_percentage.min' => 'Bobot setiap komponen harus lebih besar dari 0%.',
            'components.*.weight_percentage.max' => 'Bobot setiap komponen maksimal 100%.',
        ]);

        $classroom = Classroom::ownedBy($userId)->findOrFail((int) $validated['class_id']);
        $subject = Subject::ownedBy($userId)->findOrFail((int) $validated['subject_id']);

        $totalWeight = 0.0;
        foreach ($validated['components'] as $item) {
            $totalWeight += round((float) $item['weight_percentage'], 2);
        }
        $totalWeight = round($totalWeight, 2);

        if (abs($totalWeight - 100.0) > 0.01) {
            return redirect()->route('components.index', [
                'class_id' => $classroom->id,
                'subject_id' => $subject->id,
            ])
                ->withInput()
                ->withErrors(['components' => "Total bobot harus tepat 100.00% (saat ini: {$totalWeight}%)."]);
        }

        DB::beginTransaction();

        try {
            $existingIds = AssessmentComponent::ownedBy($userId)
                ->where('class_id', $classroom->id)
                ->where('subject_id', $subject->id)
                ->pluck('id')
                ->all();

            $keptIds = [];
            $order = 1;

            foreach ($validated['components'] as $item) {
                $compId = ! empty($item['id']) ? (int) $item['id'] : null;

                if ($compId !== null && in_array($compId, $existingIds, true)) {
                    $component = AssessmentComponent::ownedBy($userId)->findOrFail($compId);
                    $component->update([
                        'name' => trim($item['name']),
                        'weight_percentage' => round((float) $item['weight_percentage'], 2),
                        'sort_order' => $order,
                    ]);
                    $keptIds[] = $component->id;
                } else {
                    $component = AssessmentComponent::create([
                        'user_id' => $userId,
                        'class_id' => $classroom->id,
                        'subject_id' => $subject->id,
                        'name' => trim($item['name']),
                        'weight_percentage' => round((float) $item['weight_percentage'], 2),
                        'sort_order' => $order,
                    ]);
                    $keptIds[] = $component->id;
                }

                $order++;
            }

            // Soft delete komponen yang dihapus dari konfigurasi (Zero Data Loss)
            $idsToDelete = array_diff($existingIds, $keptIds);
            if (! empty($idsToDelete)) {
                AssessmentComponent::ownedBy($userId)
                    ->whereIn('id', $idsToDelete)
                    ->delete();
            }

            // Hitung ulang nilai akhir dengan bobot baru
            $this->gradeService->recalculateForClassSubject($userId, $classroom, $subject);

            AuditLogger::log(
                $userId,
                'UPDATE_COMPONENTS',
                'Classroom',
                $classroom->id,
                "Memperbarui ".count($keptIds)." komponen bobot (total 100%) untuk {$classroom->name} - {$subject->name}."
            );

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();

            return redirect()->route('components.index', [
                'class_id' => $classroom->id,
                'subject_id' => $subject->id,
            ])->withErrors(['components' => 'Gagal menyimpan komponen penilaian. Seluruh perubahan telah dibatalkan.']);
        }

        return redirect()->route('components.index', [
            'class_id' => $classroom->id,
            'subject_id' => $subject->id,
        ])->with('status', "Komponen & bobot penilaian untuk {$classroom->name} - {$subject->name} berhasil disimpan (Total 100%).");
    }
}
