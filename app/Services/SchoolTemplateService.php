<?php

namespace App\Services;

use App\Models\SchoolExcelTemplate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class SchoolTemplateService
{
    public const ALLOWED_HEADER_KEYS = [
        'school_name',
        'academic_year',
        'classroom_name',
        'subject_name',
        'kkm',
        'teacher_name',
        'teacher_nip',
        'principal_name',
        'principal_nip',
    ];

    public const ALLOWED_SINGLE_COLUMN_KEYS = [
        'no',
        'student_code',
        'student_name',
        'gender',
        'raw_score',
        'remedial_score',
        'final_score',
        'status',
        'description',
    ];

    /**
     * Validate and normalize header_mapping & column_mapping from request input.
     *
     * @param  array<string, mixed>  $rawHeaderMapping
     * @param  array<string, mixed>  $rawColumnMapping
     * @return array{header_mapping: array<string, string>, column_mapping: array<string, mixed>}
     */
    public function validateAndNormalizeMappings(array $rawHeaderMapping, array $rawColumnMapping): array
    {
        $errors = [];

        $headerMapping = [];
        foreach (self::ALLOWED_HEADER_KEYS as $key) {
            $val = isset($rawHeaderMapping[$key]) ? strtoupper(trim((string) $rawHeaderMapping[$key])) : '';
            if ($val === '') {
                continue;
            }

            if (! preg_match('/^[A-Z]{1,3}[1-9][0-9]{0,3}$/', $val)) {
                $errors["header_mapping.{$key}"] = "Koordinat sel '{$val}' tidak valid (contoh yang benar: C5, D7, AA12).";
                continue;
            }

            $headerMapping[$key] = $val;
        }

        $columnMapping = [];
        foreach (self::ALLOWED_SINGLE_COLUMN_KEYS as $key) {
            $val = isset($rawColumnMapping[$key]) ? strtoupper(trim((string) $rawColumnMapping[$key])) : '';
            if ($val === '') {
                if ($key === 'student_name') {
                    $errors['column_mapping.student_name'] = 'Kolom Nama Siswa wajib diisi (contoh: C).';
                }

                continue;
            }

            if (! preg_match('/^[A-Z]{1,3}$/', $val)) {
                $errors["column_mapping.{$key}"] = "Huruf kolom '{$val}' tidak valid (gunakan huruf A-Z tanpa angka, misal: C).";
                continue;
            }

            $columnMapping[$key] = $val;
        }

        $rawComponents = $rawColumnMapping['components'] ?? [];
        if (is_string($rawComponents)) {
            $parts = preg_split('/[\s,;]+/', trim($rawComponents)) ?: [];
        } elseif (is_array($rawComponents)) {
            $parts = $rawComponents;
        } else {
            $parts = [];
        }

        $normalizedComponents = [];
        foreach ($parts as $idx => $part) {
            $col = strtoupper(trim((string) $part));
            if ($col === '') {
                continue;
            }

            if (! preg_match('/^[A-Z]{1,3}$/', $col)) {
                $errors["column_mapping.components.{$idx}"] = "Huruf kolom komponen '{$col}' tidak valid (gunakan huruf A-Z, misal: E, F, G).";
                continue;
            }

            $normalizedComponents[] = $col;
        }

        $columnMapping['components'] = $normalizedComponents;

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'header_mapping' => $headerMapping,
            'column_mapping' => $columnMapping,
        ];
    }

    public const MAX_ZIP_ENTRIES = 500;

    public const MAX_ZIP_UNCOMPRESSED_BYTES = 31457280; // 30 MB

    /**
     * Pre-flight Zip Bomb / Decompression Bomb protection for .xlsx archives.
     */
    public static function assertSafeZipArchive(
        string $realPath,
        int $maxUncompressedBytes = self::MAX_ZIP_UNCOMPRESSED_BYTES,
        int $maxEntries = self::MAX_ZIP_ENTRIES
    ): void {
        if (! class_exists(\ZipArchive::class)) {
            return;
        }

        $zip = new \ZipArchive();
        if ($zip->open($realPath) !== true) {
            throw ValidationException::withMessages([
                'template_file' => 'File yang diunggah bukan arsip Excel (.xlsx) yang valid atau file rusak.',
            ]);
        }

        if ($zip->numFiles > $maxEntries) {
            $zip->close();

            throw ValidationException::withMessages([
                'template_file' => 'Struktur file Excel (.xlsx) terlalu kompleks atau melebihi batas aman server.',
            ]);
        }

        $totalUncompressedSize = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                continue;
            }

            $entrySize = (int) ($stat['size'] ?? 0);
            if ($entrySize < 0) {
                $zip->close();

                throw ValidationException::withMessages([
                    'template_file' => 'File Excel (.xlsx) tidak valid.',
                ]);
            }

            $totalUncompressedSize += $entrySize;
            if ($totalUncompressedSize > $maxUncompressedBytes) {
                $zip->close();

                throw ValidationException::withMessages([
                    'template_file' => 'Ukuran isi file Excel melebihi batas aman pemrosesan server (maks. 30 MB saat diekstrak).',
                ]);
            }
        }

        $zip->close();
    }

    /**
     * Verify that the uploaded file is a genuine, loadable .xlsx workbook and optionally check sheet_name.
     */
    public function verifyExcelWorkbook(UploadedFile $file, ?string $sheetName = null): void
    {
        $realPath = $file->getRealPath();
        if (! is_string($realPath) || $realPath === '' || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                'template_file' => 'File template Excel tidak dapat dibaca.',
            ]);
        }

        self::assertSafeZipArchive($realPath);

        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($realPath);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'template_file' => 'File yang diunggah bukan file Excel (.xlsx) yang valid atau file rusak.',
            ]);
        }

        if ($sheetName !== null && $sheetName !== '') {
            if (! $spreadsheet->sheetNameExists($sheetName)) {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);

                throw ValidationException::withMessages([
                    'sheet_name' => "Sheet dengan nama '{$sheetName}' tidak ditemukan di dalam file Excel tersebut.",
                ]);
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
    }

    /**
     * Store uploaded .xlsx file into private local disk under school_templates/{user_id}/.
     */
    public function storeTemplateFile(int $userId, UploadedFile $file): string
    {
        $directory = "school_templates/{$userId}";
        $filename = Str::uuid()->toString().'.xlsx';

        $storedPath = Storage::disk('local')->putFileAs($directory, $file, $filename);

        if (! is_string($storedPath) || $storedPath === '') {
            throw ValidationException::withMessages([
                'template_file' => 'Gagal menyimpan file template ke penyimpanan server.',
            ]);
        }

        return $storedPath;
    }

    /**
     * Verify sheet_name against an already stored template file on disk.
     */
    public function verifyExistingWorkbookSheet(SchoolExcelTemplate $template, ?string $sheetName): void
    {
        if ($sheetName === null || $sheetName === '') {
            return;
        }

        if (! Storage::disk('local')->exists($template->file_path)) {
            throw ValidationException::withMessages([
                'sheet_name' => 'File template asli tidak ditemukan di penyimpanan.',
            ]);
        }

        $fullPath = Storage::disk('local')->path($template->file_path);

        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($fullPath);
            $exists = $spreadsheet->sheetNameExists($sheetName);
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'sheet_name' => 'Gagal memeriksa nama sheet pada file template.',
            ]);
        }

        if (! $exists) {
            throw ValidationException::withMessages([
                'sheet_name' => "Sheet dengan nama '{$sheetName}' tidak ditemukan di dalam file template.",
            ]);
        }
    }

    /**
     * Delete physical file from private storage if it exists.
     */
    public function deleteStoredFile(?string $filePath): void
    {
        if (is_string($filePath) && $filePath !== '' && Storage::disk('local')->exists($filePath)) {
            Storage::disk('local')->delete($filePath);
        }
    }
}
