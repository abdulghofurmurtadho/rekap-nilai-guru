<?php

namespace App\Http\Controllers;

use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\SchoolExcelTemplate;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\ExcelTemplateAnalyzerService;
use App\Services\SchoolTemplateExportService;
use App\Services\SchoolTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SchoolTemplateController extends Controller
{
    public function index(): View
    {
        $userId = (int) Auth::id();

        $templates = SchoolExcelTemplate::ownedBy($userId)
            ->orderByDesc('updated_at')
            ->orderBy('name')
            ->get();

        $classes = Classroom::ownedBy($userId)->orderBy('name')->get();
        $subjects = Subject::ownedBy($userId)->orderBy('name')->get();

        return view('school-templates.index', [
            'templates' => $templates,
            'classes' => $classes,
            'subjects' => $subjects,
        ]);
    }

    public function store(
        Request $request,
        SchoolTemplateService $templateService,
        ExcelTemplateAnalyzerService $analyzerService
    ): RedirectResponse {
        $user = Auth::user();
        if (! $user || ! $user->canAccessProFeatures()) {
            abort(403, 'Fitur Tiru Format Excel Sekolah Otomatis khusus untuk akun VIP.');
        }

        $userId = (int) $user->id;

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'template_file' => [
                'required',
                'file',
                'max:5120',
                'extensions:xlsx',
                'mimes:xlsx',
                'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
            'sheet_name' => ['nullable', 'string', 'max:100'],
            'start_row' => ['nullable', 'integer', 'min:1', 'max:500'],
            'sample_row_count' => ['nullable', 'integer', 'min:1', 'max:500'],
            'header_mapping' => ['nullable', 'array'],
            'column_mapping' => ['nullable', 'array'],
            'auto_create_components' => ['nullable', 'boolean'],
            'target_class_id' => ['nullable', 'integer'],
            'target_subject_id' => ['nullable', 'integer'],
        ], [
            'template_file.extensions' => 'File contoh wajib berformat Excel (.xlsx).',
            'template_file.mimes' => 'File contoh wajib berformat Excel (.xlsx).',
            'template_file.mimetypes' => 'File contoh wajib berformat Excel (.xlsx) yang valid.',
            'template_file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $sheetName = isset($validated['sheet_name']) && trim($validated['sheet_name']) !== ''
            ? trim($validated['sheet_name'])
            : null;

        $file = $request->file('template_file');
        $templateService->verifyExcelWorkbook($file, $sheetName);

        // Zero-Config Auto-Detection from the uploaded sample .xlsx file
        $analyzed = $analyzerService->analyze($file, $sheetName);

        $rawHeaderMapping = $this->mergeHeaderMapping(
            $analyzed['header_mapping'],
            is_array($validated['header_mapping'] ?? null) ? $validated['header_mapping'] : []
        );

        $rawColumnMapping = $this->mergeColumnMapping(
            $analyzed['column_mapping'],
            is_array($validated['column_mapping'] ?? null) ? $validated['column_mapping'] : []
        );

        $mappings = $templateService->validateAndNormalizeMappings($rawHeaderMapping, $rawColumnMapping);

        $startRow = ! empty($validated['start_row'])
            ? (int) $validated['start_row']
            : (int) $analyzed['start_row'];

        $sampleRowCount = ! empty($validated['sample_row_count'])
            ? (int) $validated['sample_row_count']
            : (int) $analyzed['sample_row_count'];

        $defaultName = trim((string) pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $templateName = isset($validated['name']) && trim($validated['name']) !== ''
            ? trim($validated['name'])
            : ($defaultName !== '' ? $defaultName : 'Format Excel Sekolah');

        $storedPath = $templateService->storeTemplateFile($userId, $file);

        $template = SchoolExcelTemplate::create([
            'user_id' => $userId,
            'name' => mb_substr($templateName, 0, 150),
            'file_path' => $storedPath,
            'original_filename' => $file->getClientOriginalName(),
            'sheet_name' => $sheetName,
            'start_row' => $startRow,
            'sample_row_count' => $sampleRowCount,
            'header_mapping' => $mappings['header_mapping'],
            'column_mapping' => $mappings['column_mapping'],
            'detected_summary' => $analyzed['detected_summary'],
        ]);

        if ($request->boolean('auto_create_components') && ! empty($analyzed['component_names'])) {
            $this->autoCreateComponentsFromSample(
                $userId,
                $analyzed['component_names'],
                isset($validated['target_class_id']) ? (int) $validated['target_class_id'] : null,
                isset($validated['target_subject_id']) ? (int) $validated['target_subject_id'] : null
            );
        }

        AuditLogger::log(
            $userId,
            'CREATE_SCHOOL_TEMPLATE',
            'SchoolExcelTemplate',
            $template->id,
            "Menyimpan & mempelajari otomatis format Excel sekolah: {$template->name} ({$template->detected_summary})."
        );

        return redirect()->route('school-templates.index')
            ->with('status', 'Format "'.$template->name.'" berhasil dipelajari otomatis dan siap digunakan! '.$template->detected_summary);
    }

    public function update(
        Request $request,
        int $schoolTemplate,
        SchoolTemplateService $templateService,
        ExcelTemplateAnalyzerService $analyzerService
    ): RedirectResponse {
        $user = Auth::user();
        if (! $user || ! $user->canAccessProFeatures()) {
            abort(403, 'Fitur Tiru Format Excel Sekolah Otomatis khusus untuk akun VIP.');
        }

        $userId = (int) $user->id;
        $template = SchoolExcelTemplate::ownedBy($userId)->findOrFail($schoolTemplate);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'template_file' => [
                'nullable',
                'file',
                'max:5120',
                'extensions:xlsx',
                'mimes:xlsx',
                'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
            'sheet_name' => ['nullable', 'string', 'max:100'],
            'start_row' => ['required', 'integer', 'min:1', 'max:500'],
            'sample_row_count' => ['nullable', 'integer', 'min:1', 'max:500'],
            'header_mapping' => ['nullable', 'array'],
            'column_mapping' => ['required', 'array'],
        ], [
            'template_file.extensions' => 'File template wajib berformat Excel (.xlsx).',
            'template_file.mimes' => 'File template wajib berformat Excel (.xlsx).',
            'template_file.mimetypes' => 'File template wajib berformat Excel (.xlsx) yang valid.',
            'template_file.max' => 'Ukuran file template maksimal 5 MB.',
        ]);

        $sheetName = isset($validated['sheet_name']) && trim($validated['sheet_name']) !== ''
            ? trim($validated['sheet_name'])
            : null;

        $mappings = $templateService->validateAndNormalizeMappings(
            $validated['header_mapping'] ?? [],
            $validated['column_mapping'] ?? []
        );

        $filePath = $template->file_path;
        $originalFilename = $template->original_filename;
        $sampleRowCount = ! empty($validated['sample_row_count'])
            ? (int) $validated['sample_row_count']
            : (int) ($template->sample_row_count ?: 1);
        $detectedSummary = $template->detected_summary;

        if ($request->hasFile('template_file')) {
            $file = $request->file('template_file');
            $templateService->verifyExcelWorkbook($file, $sheetName);
            $analyzed = $analyzerService->analyze($file, $sheetName);
            $newPath = $templateService->storeTemplateFile($userId, $file);
            $templateService->deleteStoredFile($template->file_path);

            $filePath = $newPath;
            $originalFilename = $file->getClientOriginalName();
            if (empty($validated['sample_row_count'])) {
                $sampleRowCount = $analyzed['sample_row_count'];
            }
            $detectedSummary = $analyzed['detected_summary'];
        } else {
            $templateService->verifyExistingWorkbookSheet($template, $sheetName);
        }

        $template->update([
            'name' => trim($validated['name']),
            'file_path' => $filePath,
            'original_filename' => $originalFilename,
            'sheet_name' => $sheetName,
            'start_row' => (int) $validated['start_row'],
            'sample_row_count' => $sampleRowCount,
            'header_mapping' => $mappings['header_mapping'],
            'column_mapping' => $mappings['column_mapping'],
            'detected_summary' => $detectedSummary,
        ]);

        AuditLogger::log(
            $userId,
            'UPDATE_SCHOOL_TEMPLATE',
            'SchoolExcelTemplate',
            $template->id,
            "Memperbarui pemetaan template Excel sekolah: {$template->name}."
        );

        return redirect()->route('school-templates.index')
            ->with('status', 'Pemetaan template "'.$template->name.'" berhasil diperbarui.');
    }

    public function destroy(
        int $schoolTemplate,
        SchoolTemplateService $templateService
    ): RedirectResponse {
        $userId = (int) Auth::id();
        $template = SchoolExcelTemplate::ownedBy($userId)->findOrFail($schoolTemplate);

        $templateName = $template->name;
        $templateId = $template->id;

        $templateService->deleteStoredFile($template->file_path);
        $template->delete();

        AuditLogger::log(
            $userId,
            'DELETE_SCHOOL_TEMPLATE',
            'SchoolExcelTemplate',
            $templateId,
            "Menghapus template Excel sekolah: {$templateName}."
        );

        return redirect()->route('school-templates.index')
            ->with('status', 'Template sekolah "'.$templateName.'" berhasil dihapus.');
    }

    public function downloadOriginal(int $schoolTemplate): StreamedResponse
    {
        $userId = (int) Auth::id();
        $template = SchoolExcelTemplate::ownedBy($userId)->findOrFail($schoolTemplate);

        if (
            ! str_starts_with((string) $template->file_path, "school_templates/{$userId}/")
            || str_contains((string) $template->file_path, '..')
            || ! Storage::disk('local')->exists($template->file_path)
        ) {
            abort(404, 'File template asli tidak ditemukan.');
        }

        $safeDownloadName = Str::slug(pathinfo($template->original_filename, PATHINFO_FILENAME), '_') ?: 'template_sekolah';

        return Storage::disk('local')->download(
            $template->file_path,
            $safeDownloadName.'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function export(
        Request $request,
        SchoolTemplateExportService $exportService
    ): Response {
        $user = Auth::user();
        if (! $user || ! $user->canAccessProFeatures()) {
            abort(403, 'Fitur Tiru Format Excel Sekolah Otomatis khusus untuk akun VIP.');
        }

        $userId = (int) $user->id;

        $validated = $request->validate([
            'template_id' => ['required', 'integer'],
            'class_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'topic' => ['nullable', 'string', 'max:300'],
        ]);

        $template = SchoolExcelTemplate::ownedBy($userId)->findOrFail((int) $validated['template_id']);
        $classroom = Classroom::ownedBy($userId)->findOrFail((int) $validated['class_id']);
        $subject = Subject::ownedBy($userId)->findOrFail((int) $validated['subject_id']);
        $topicSummary = mb_substr(trim((string) ($validated['topic'] ?? '')), 0, 300);

        $excelContent = $exportService->export(
            $user,
            $template,
            $classroom,
            $subject,
            $topicSummary
        );

        AuditLogger::log(
            $userId,
            'EXPORT_SCHOOL_TEMPLATE',
            'SchoolExcelTemplate',
            $template->id,
            "Mengekspor rekap nilai format sekolah ({$template->name}) untuk {$classroom->name} - {$subject->name}."
        );

        $safeClass = Str::slug($classroom->name, '_');
        $safeSubject = Str::slug($subject->name, '_');
        $filename = sprintf('rekap_%s_%s.xlsx', $safeClass, $safeSubject);

        return response($excelContent, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * @param  array<string, string>  $detected
     * @param  array<string, mixed>  $manual
     * @return array<string, mixed>
     */
    private function mergeHeaderMapping(array $detected, array $manual): array
    {
        $result = $detected;
        foreach ($manual as $key => $val) {
            if (is_string($val) && trim($val) !== '') {
                $result[$key] = trim($val);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $detected
     * @param  array<string, mixed>  $manual
     * @return array<string, mixed>
     */
    private function mergeColumnMapping(array $detected, array $manual): array
    {
        $result = $detected;
        foreach ($manual as $key => $val) {
            if ($key === 'components') {
                if (is_array($val) && array_filter($val, fn ($item) => trim((string) $item) !== '') !== []) {
                    $result['components'] = $val;
                } elseif (is_string($val) && trim($val) !== '') {
                    $result['components'] = $val;
                }

                continue;
            }

            if (is_string($val) && trim($val) !== '') {
                $result[$key] = trim($val);
            }
        }

        return $result;
    }

    /**
     * Automatically create equal-weight assessment components from detected sample columns
     * if the target class & subject do not yet have any assessment components.
     *
     * @param  list<string>  $componentNames
     */
    private function autoCreateComponentsFromSample(
        int $userId,
        array $componentNames,
        ?int $classId,
        ?int $subjectId
    ): void {
        $classroom = $classId
            ? Classroom::ownedBy($userId)->find($classId)
            : Classroom::ownedBy($userId)->first();

        $subject = $subjectId
            ? Subject::ownedBy($userId)->find($subjectId)
            : Subject::ownedBy($userId)->first();

        if (! $classroom || ! $subject) {
            return;
        }

        $existingCount = AssessmentComponent::ownedBy($userId)
            ->where('class_id', $classroom->id)
            ->where('subject_id', $subject->id)
            ->count();

        if ($existingCount > 0) {
            return;
        }

        $count = count($componentNames);
        if ($count < 1) {
            return;
        }

        $baseWeight = floor((100 / $count) * 100) / 100;
        $remainder = round(100 - ($baseWeight * $count), 2);

        foreach ($componentNames as $idx => $name) {
            $weight = $idx === ($count - 1) ? round($baseWeight + $remainder, 2) : $baseWeight;
            AssessmentComponent::create([
                'user_id' => $userId,
                'class_id' => $classroom->id,
                'subject_id' => $subject->id,
                'name' => $name,
                'weight_percentage' => $weight,
                'sort_order' => $idx + 1,
            ]);
        }
    }
}
