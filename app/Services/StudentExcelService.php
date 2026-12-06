<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class StudentExcelService
{
    public const MAX_ROWS = 1000;

    /**
     * Membuat file template XLSX resmi dengan kolom NIS berformat TEXT (STRING).
     */
    public function buildTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Siswa');

        $headers = [
            'A1' => 'student_code',
            'B1' => 'full_name',
            'C1' => 'gender',
            'D1' => 'status',
        ];

        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '312E81'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);

        // Format kolom A sebagai TEXT agar angka nol di depan (00123) tidak hilang di Excel
        $sheet->getStyle('A2:A200')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        // Baris contoh dengan leading zero
        $samples = [
            ['00123', 'Contoh Siswa Pertama', 'L', 'active'],
            ['00124', 'Contoh Siswa Kedua', 'P', 'active'],
        ];

        foreach ($samples as $index => $row) {
            $rowNum = $index + 2;
            $sheet->setCellValueExplicit("A{$rowNum}", $row[0], DataType::TYPE_STRING);
            $sheet->setCellValue("B{$rowNum}", $row[1]);
            $sheet->setCellValue("C{$rowNum}", $row[2]);
            $sheet->setCellValue("D{$rowNum}", $row[3]);
        }

        $sheet->getColumnDimension('A')->setWidth(18);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(12);
        $sheet->getColumnDimension('D')->setWidth(14);

        return $spreadsheet;
    }

    public function writeTemplateToStream(Spreadsheet $spreadsheet): string
    {
        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    /**
     * Membaca file XLSX/CSV dan memvalidasi tiap baris sebelum disimpan ke DB.
     *
     * @return array{
     *     error: ?string,
     *     rows: array<int, array<string, mixed>>,
     *     valid_rows: array<int, array<string, mixed>>,
     *     valid_count: int,
     *     error_count: int
     * }
     */
    public function parseAndValidate(UploadedFile $file, int $userId): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['xlsx', 'xls', 'csv'], true)) {
            return [
                'error' => 'Format file tidak didukung. Gunakan file .xlsx, .xls, atau .csv.',
                'rows' => [],
                'valid_rows' => [],
                'valid_count' => 0,
                'error_count' => 0,
            ];
        }

        $previousBinder = Cell::getValueBinder();
        Cell::setValueBinder(new StringValueBinder());

        try {
            if ($extension === 'csv') {
                $reader = new Csv();
                $reader->setReadDataOnly(true);
                $reader->setPreserveNullString(true);
                $spreadsheet = $reader->load($file->getRealPath());
            } elseif ($extension === 'xlsx') {
                SchoolTemplateService::assertSafeZipArchive($file->getRealPath());
                $reader = IOFactory::createReader('Xlsx');
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($file->getRealPath());
            } else {
                $reader = IOFactory::createReader('Xls');
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($file->getRealPath());
            }
        } catch (Throwable $e) {
            return [
                'error' => 'File Excel/CSV rusak atau tidak dapat dibaca. Pastikan menggunakan template resmi.',
                'rows' => [],
                'valid_rows' => [],
                'valid_count' => 0,
                'error_count' => 0,
            ];
        } finally {
            Cell::setValueBinder($previousBinder ?? new DefaultValueBinder());
        }

        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();

        if ($highestRow > self::MAX_ROWS + 1) {
            return [
                'error' => 'File terlalu besar: maksimal '.self::MAX_ROWS.' baris siswa per sekali import. Pecah menjadi beberapa file.',
                'rows' => [],
                'valid_rows' => [],
                'valid_count' => 0,
                'error_count' => 0,
            ];
        }

        if ($highestRow < 2) {
            return [
                'error' => 'File tidak berisi data siswa (minimal 1 baris setelah header).',
                'rows' => [],
                'valid_rows' => [],
                'valid_count' => 0,
                'error_count' => 0,
            ];
        }

        // Pemetaan header fleksibel (mendukung nama kolom template maupun label bahasa Indonesia)
        $headerMap = $this->detectHeaderColumns($sheet);
        if ($headerMap['full_name'] === null) {
            return [
                'error' => 'Kolom nama siswa tidak ditemukan. Pastikan baris pertama berisi header: student_code, full_name, gender, status.',
                'rows' => [],
                'valid_rows' => [],
                'valid_count' => 0,
                'error_count' => 0,
            ];
        }

        $existingCodes = Student::where('user_id', $userId)
            ->pluck('student_code')
            ->map(fn ($code) => trim((string) $code))
            ->flip()
            ->all();

        $seenInFile = [];
        $rows = [];
        $validRows = [];

        for ($rowNum = 2; $rowNum <= $highestRow; $rowNum++) {
            $rawCode = $headerMap['student_code'] !== null
                ? $this->readCellAsString($sheet, $headerMap['student_code'], $rowNum)
                : '';
            $rawName = $this->readCellAsString($sheet, $headerMap['full_name'], $rowNum);
            $rawGender = $headerMap['gender'] !== null
                ? strtoupper($this->readCellAsString($sheet, $headerMap['gender'], $rowNum))
                : '';
            $rawStatus = $headerMap['status'] !== null
                ? strtolower($this->readCellAsString($sheet, $headerMap['status'], $rowNum))
                : '';

            // Lewati baris yang benar-benar kosong
            if ($rawCode === '' && $rawName === '' && $rawGender === '' && $rawStatus === '') {
                continue;
            }

            $errors = [];

            if ($rawName === '') {
                $errors[] = 'Nama lengkap siswa kosong.';
            } elseif (mb_strlen($rawName) > 150) {
                $errors[] = 'Nama lengkap melebihi 150 karakter.';
            }

            if ($rawCode !== '') {
                if (mb_strlen($rawCode) > 50) {
                    $errors[] = 'Kode siswa / NIS melebihi 50 karakter.';
                }
                if (isset($existingCodes[$rawCode])) {
                    $errors[] = "Kode siswa '{$rawCode}' sudah terdaftar di database.";
                }
                if (isset($seenInFile[$rawCode])) {
                    $errors[] = "Kode siswa '{$rawCode}' duplikat di dalam file (baris {$seenInFile[$rawCode]}).";
                } else {
                    $seenInFile[$rawCode] = $rowNum;
                }
            }

            $normalizedGender = null;
            if ($rawGender !== '') {
                if (in_array($rawGender, ['L', 'LAKI-LAKI', 'LK'], true)) {
                    $normalizedGender = 'L';
                } elseif (in_array($rawGender, ['P', 'PEREMPUAN', 'PR'], true)) {
                    $normalizedGender = 'P';
                } else {
                    $errors[] = "Jenis kelamin '{$rawGender}' tidak valid (gunakan L atau P).";
                }
            }

            $normalizedStatus = 'active';
            if ($rawStatus !== '') {
                if (in_array($rawStatus, ['active', 'moved', 'graduated'], true)) {
                    $normalizedStatus = $rawStatus;
                } else {
                    $errors[] = "Status '{$rawStatus}' tidak valid (gunakan active, moved, atau graduated).";
                }
            }

            $isValid = count($errors) === 0;
            $rowItem = [
                'row_number' => $rowNum,
                'student_code' => $rawCode,
                'full_name' => $rawName,
                'gender' => $normalizedGender,
                'status' => $normalizedStatus,
                'is_valid' => $isValid,
                'errors' => $errors,
            ];

            $rows[] = $rowItem;
            if ($isValid) {
                $validRows[] = [
                    'student_code' => $rawCode,
                    'full_name' => $rawName,
                    'gender' => $normalizedGender,
                    'status' => $normalizedStatus,
                ];
            }
        }

        if (count($rows) === 0) {
            return [
                'error' => 'Tidak ada baris data yang dapat diproses dari file tersebut.',
                'rows' => [],
                'valid_rows' => [],
                'valid_count' => 0,
                'error_count' => 0,
            ];
        }

        return [
            'error' => null,
            'rows' => $rows,
            'valid_rows' => $validRows,
            'valid_count' => count($validRows),
            'error_count' => count($rows) - count($validRows),
        ];
    }

    /**
     * @return array{student_code: ?string, full_name: ?string, gender: ?string, status: ?string}
     */
    private function detectHeaderColumns($sheet): array
    {
        $map = [
            'student_code' => null,
            'full_name' => null,
            'gender' => null,
            'status' => null,
        ];

        $highestColumn = $sheet->getHighestDataColumn();
        $highestColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        for ($colIdx = 1; $colIdx <= min($highestColIndex, 20); $colIdx++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            $value = strtolower(trim((string) $sheet->getCell("{$colLetter}1")->getValue()));
            $normalized = preg_replace('/[^a-z0-9_]/', '_', $value) ?? '';

            if ($map['student_code'] === null && in_array($normalized, ['student_code', 'nis', 'nisn', 'kode_siswa', 'kode'], true)) {
                $map['student_code'] = $colLetter;
            } elseif ($map['full_name'] === null && in_array($normalized, ['full_name', 'nama', 'nama_lengkap', 'nama_siswa'], true)) {
                $map['full_name'] = $colLetter;
            } elseif ($map['gender'] === null && in_array($normalized, ['gender', 'jk', 'jenis_kelamin', 'l_p'], true)) {
                $map['gender'] = $colLetter;
            } elseif ($map['status'] === null && in_array($normalized, ['status', 'status_siswa'], true)) {
                $map['status'] = $colLetter;
            }
        }

        return $map;
    }

    /**
     * Membaca sel secara ketat sebagai STRING agar leading zero tidak hilang.
     */
    private function readCellAsString($sheet, string $colLetter, int $rowNum): string
    {
        $cell = $sheet->getCell("{$colLetter}{$rowNum}");
        $rawValue = $cell->getValue();

        if ($rawValue === null) {
            return '';
        }

        if (is_string($rawValue)) {
            return trim($rawValue);
        }

        // Jika Excel menyimpan sebagai numeric dengan format tertentu, ambil formatted value sebagai string
        return trim((string) $cell->getFormattedValue());
    }
}
