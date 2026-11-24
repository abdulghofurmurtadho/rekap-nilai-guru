<?php

namespace App\Http\Controllers;

use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\StudentScore;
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
        $copySources = collect();

        if ($selectedClass && $selectedSubject) {
            $components = AssessmentComponent::ownedBy($userId)
                ->where('class_id', $selectedClass->id)
                ->where('subject_id', $selectedSubject->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $totalWeight = round((float) $components->sum(fn ($c) => (float) $c->weight_percentage), 2);

            // Daftar sumber bobot (Kelas + Mapel lain milik guru yang punya komponen aktif)
            $copySources = AssessmentComponent::ownedBy($userId)
                ->whereHas('classroom')
                ->whereHas('subject')
                ->with(['classroom.academicYear', 'subject'])
                ->get()
                ->groupBy(fn ($c) => "{$c->class_id}:{$c->subject_id}")
                ->filter(fn ($group) => ! ($group->first()->class_id === $selectedClass->id && $group->first()->subject_id === $selectedSubject->id))
                ->map(function ($group) {
                    $first = $group->first();

                    return [
                        'class_id' => $first->class_id,
                        'subject_id' => $first->subject_id,
                        'label' => $first->classroom->name.' — '.$first->subject->name.' ('.$group->count().' komponen)',
                    ];
                })
                ->values();
        }

        return view('components.index', compact(
            'classes',
            'subjects',
            'selectedClass',
            'selectedSubject',
            'components',
            'totalWeight',
            'copySources',
        ));
    }

    public function copyFrom(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'source_pair' => ['nullable', 'string', 'regex:/^\d+:\d+$/'],
            'source_class_id' => ['required_without:source_pair', 'nullable', 'integer'],
            'source_subject_id' => ['required_without:source_pair', 'nullable', 'integer'],
            'target_class_id' => ['required', 'integer'],
            'target_subject_id' => ['required', 'integer'],
        ], [
            'source_pair.regex' => 'Pilihan sumber bobot tidak valid.',
        ]);

        if (! empty($validated['source_pair'])) {
            [$srcClassId, $srcSubjectId] = array_map('intval', explode(':', $validated['source_pair']));
        } else {
            $srcClassId = (int) $validated['source_class_id'];
            $srcSubjectId = (int) $validated['source_subject_id'];
        }

        // Strict anti-IDOR: seluruh kelas & mapel sumber maupun tujuan wajib milik guru yang login
        $sourceClass = Classroom::ownedBy($userId)->findOrFail($srcClassId);
        $sourceSubject = Subject::ownedBy($userId)->findOrFail($srcSubjectId);
        $targetClass = Classroom::ownedBy($userId)->findOrFail((int) $validated['target_class_id']);
        $targetSubject = Subject::ownedBy($userId)->findOrFail((int) $validated['target_subject_id']);

        if ($sourceClass->id === $targetClass->id && $sourceSubject->id === $targetSubject->id) {
            return redirect()->route('components.index', [
                'class_id' => $targetClass->id,
                'subject_id' => $targetSubject->id,
            ])->withErrors(['copy' => 'Kelas dan mata pelajaran sumber tidak boleh sama dengan tujuan.']);
        }

        $sourceComponents = AssessmentComponent::ownedBy($userId)
            ->where('class_id', $sourceClass->id)
            ->where('subject_id', $sourceSubject->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($sourceComponents->isEmpty()) {
            return redirect()->route('components.index', [
                'class_id' => $targetClass->id,
                'subject_id' => $targetSubject->id,
            ])->withErrors(['copy' => 'Kelas/mapel sumber belum memiliki komponen bobot untuk disalin.']);
        }

        // Cegah nilai tersimpan tersembunyi: tujuan yang sudah berisi nilai tidak boleh ditimpa komponennya
        $targetComponentIds = AssessmentComponent::ownedBy($userId)
            ->where('class_id', $targetClass->id)
            ->where('subject_id', $targetSubject->id)
            ->pluck('id');

        $hasStoredScores = $targetComponentIds->isNotEmpty() && StudentScore::ownedBy($userId)
            ->whereIn('component_id', $targetComponentIds)
            ->whereNotNull('score')
            ->exists();

        if ($hasStoredScores) {
            return redirect()->route('components.index', [
                'class_id' => $targetClass->id,
                'subject_id' => $targetSubject->id,
            ])->withErrors(['copy' => 'Penyalinan dibatalkan: kelas & mapel tujuan sudah memiliki nilai tersimpan. Salin bobot hanya untuk kombinasi yang belum berisi nilai agar nilai lama tidak tersembunyi.']);
        }

        DB::beginTransaction();

        try {
            // Soft-delete komponen lama pada tujuan (Zero Data Loss)
            AssessmentComponent::ownedBy($userId)
                ->where('class_id', $targetClass->id)
                ->where('subject_id', $targetSubject->id)
                ->delete();

            foreach ($sourceComponents as $index => $src) {
                AssessmentComponent::create([
                    'user_id' => $userId,
                    'class_id' => $targetClass->id,
                    'subject_id' => $targetSubject->id,
                    'name' => $src->name,
                    'weight_percentage' => $src->weight_percentage,
                    'sort_order' => $index + 1,
                ]);
            }

            $this->gradeService->recalculateForClassSubject($userId, $targetClass, $targetSubject);

            AuditLogger::log(
                $userId,
                'COPY_COMPONENTS',
                'Classroom',
                $targetClass->id,
                "Menyalin {$sourceComponents->count()} komponen bobot dari {$sourceClass->name} ({$sourceSubject->name}) ke {$targetClass->name} ({$targetSubject->name})."
            );

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();

            return redirect()->route('components.index', [
                'class_id' => $targetClass->id,
                'subject_id' => $targetSubject->id,
            ])->withErrors(['copy' => 'Gagal menyalin pengaturan bobot. Seluruh perubahan dibatalkan.']);
        }

        return redirect()->route('components.index', [
            'class_id' => $targetClass->id,
            'subject_id' => $targetSubject->id,
        ])->with('status', "Berhasil menyalin {$sourceComponents->count()} komponen bobot dari {$sourceClass->name} — {$sourceSubject->name}.");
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
