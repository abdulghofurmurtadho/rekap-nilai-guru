<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\StudentCodeGenerator;
use App\Services\StudentExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentImportController extends Controller
{
    public function __construct(
        private readonly StudentExcelService $excelService,
        private readonly StudentCodeGenerator $codeGenerator,
    ) {}

    public function index(Request $request): View
    {
        $userId = Auth::id();
        $classes = Classroom::ownedBy($userId)
            ->with('academicYear')
            ->orderBy('name')
            ->get();

        $preview = $request->session()->get($this->previewSessionKey($userId));

        return view('students.import', compact('classes', 'preview'));
    }

    public function downloadTemplate(): Response
    {
        $spreadsheet = $this->excelService->buildTemplateSpreadsheet();
        $content = $this->excelService->writeTemplateToStream($spreadsheet);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template_import_siswa.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        $validated = $request->validate([
            'class_id' => ['required', 'integer'],
            'file' => ['required', 'file', 'max:5120', 'extensions:xlsx,xls,csv', 'mimes:xlsx,xls,csv,txt'],
        ], [
            'class_id.required' => 'Pilih kelas tujuan terlebih dahulu.',
            'file.required' => 'Pilih file Excel (.xlsx/.xls) atau CSV untuk diimpor.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
            'file.extensions' => 'Format file harus .xlsx, .xls, atau .csv.',
            'file.mimes' => 'Tipe file tidak valid. Gunakan file Excel (.xlsx/.xls) atau CSV.',
        ]);

        $classroom = Classroom::ownedBy($userId)->findOrFail((int) $validated['class_id']);

        $result = $this->excelService->parseAndValidate($request->file('file'), $userId);

        if ($result['error'] !== null) {
            $request->session()->forget($this->previewSessionKey($userId));

            return redirect()->route('students.import.index')
                ->withErrors(['file' => $result['error']]);
        }

        $request->session()->put($this->previewSessionKey($userId), [
            'class_id' => $classroom->id,
            'class_name' => $classroom->name,
            'file_name' => $request->file('file')->getClientOriginalName(),
            'rows' => $result['rows'],
            'valid_rows' => $result['valid_rows'],
            'valid_count' => $result['valid_count'],
            'error_count' => $result['error_count'],
        ]);

        return redirect()->route('students.import.index')
            ->with('status', "Pratinjau selesai: {$result['valid_count']} baris valid, {$result['error_count']} baris bermasalah.");
    }

    public function confirm(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        $sessionKey = $this->previewSessionKey($userId);
        $preview = $request->session()->get($sessionKey);

        if (! $preview || empty($preview['valid_rows'])) {
            return redirect()->route('students.import.index')
                ->withErrors(['file' => 'Tidak ada data pratinjau valid yang siap disimpan. Silakan unggah file terlebih dahulu.']);
        }

        $classroom = Classroom::ownedBy($userId)->findOrFail((int) $preview['class_id']);
        $validRows = $preview['valid_rows'];

        $importedCount = 0;

        DB::transaction(function () use ($userId, $classroom, $validRows, &$importedCount, $preview): void {
            $reservedCodes = [];

            foreach ($validRows as $row) {
                $code = trim((string) ($row['student_code'] ?? ''));
                if ($code === '') {
                    $code = $this->codeGenerator->generate($userId, $reservedCodes);
                }
                $reservedCodes[] = $code;

                Student::create([
                    'user_id' => $userId,
                    'class_id' => $classroom->id,
                    'student_code' => $code,
                    'full_name' => $row['full_name'],
                    'gender' => $row['gender'],
                    'status' => $row['status'] ?? 'active',
                ]);

                $importedCount++;
            }

            AuditLogger::log(
                $userId,
                'IMPORT_STUDENTS',
                'Classroom',
                $classroom->id,
                "Mengimpor {$importedCount} siswa ke kelas {$classroom->name} dari file {$preview['file_name']}."
            );
        });

        $request->session()->forget($sessionKey);

        return redirect()->route('students.index', ['class_id' => $classroom->id])
            ->with('status', "{$importedCount} siswa berhasil diimpor ke kelas {$classroom->name}.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget($this->previewSessionKey(Auth::id()));

        return redirect()->route('students.import.index')
            ->with('status', 'Pratinjau import dibatalkan.');
    }

    private function previewSessionKey(int $userId): string
    {
        return "student_import_preview_{$userId}";
    }
}
