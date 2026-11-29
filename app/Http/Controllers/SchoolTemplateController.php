<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\SchoolExcelTemplate;
use App\Models\Subject;
use App\Services\AuditLogger;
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

        return view('school-templates.index', [
            'templates' => $templates,
        ]);
    }

    public function store(
        Request $request,
        SchoolTemplateService $templateService
    ): RedirectResponse {
        $userId = (int) Auth::id();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'template_file' => [
                'required',
                'file',
                'max:5120',
                'extensions:xlsx',
                'mimes:xlsx',
                'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
            'sheet_name' => ['nullable', 'string', 'max:100'],
            'start_row' => ['required', 'integer', 'min:1', 'max:500'],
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

        $file = $request->file('template_file');
        $templateService->verifyExcelWorkbook($file, $sheetName);
        $storedPath = $templateService->storeTemplateFile($userId, $file);

        $template = SchoolExcelTemplate::create([
            'user_id' => $userId,
            'name' => trim($validated['name']),
            'file_path' => $storedPath,
            'original_filename' => $file->getClientOriginalName(),
            'sheet_name' => $sheetName,
            'start_row' => (int) $validated['start_row'],
            'header_mapping' => $mappings['header_mapping'],
            'column_mapping' => $mappings['column_mapping'],
        ]);

        AuditLogger::log(
            $userId,
            'CREATE_SCHOOL_TEMPLATE',
            'SchoolExcelTemplate',
            $template->id,
            "Menambahkan template Excel sekolah: {$template->name} ({$template->original_filename})."
        );

        return redirect()->route('school-templates.index')
            ->with('status', 'Template sekolah "'.$template->name.'" berhasil disimpan.');
    }

    public function update(
        Request $request,
        int $schoolTemplate,
        SchoolTemplateService $templateService
    ): RedirectResponse {
        $userId = (int) Auth::id();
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

        if ($request->hasFile('template_file')) {
            $file = $request->file('template_file');
            $templateService->verifyExcelWorkbook($file, $sheetName);
            $newPath = $templateService->storeTemplateFile($userId, $file);
            $templateService->deleteStoredFile($template->file_path);

            $filePath = $newPath;
            $originalFilename = $file->getClientOriginalName();
        } else {
            $templateService->verifyExistingWorkbookSheet($template, $sheetName);
        }

        $template->update([
            'name' => trim($validated['name']),
            'file_path' => $filePath,
            'original_filename' => $originalFilename,
            'sheet_name' => $sheetName,
            'start_row' => (int) $validated['start_row'],
            'header_mapping' => $mappings['header_mapping'],
            'column_mapping' => $mappings['column_mapping'],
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

        if (! Storage::disk('local')->exists($template->file_path)) {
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
        $userId = (int) Auth::id();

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
            Auth::user(),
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
        $filename = sprintf('rekap_custom_%s_%s.xlsx', $safeClass, $safeSubject);

        return response($excelContent, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
