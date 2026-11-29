<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\SchoolExcelTemplate;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class SchoolTemplateExportService
{
    public function __construct(
        private readonly GradeExportService $gradeExportService
    ) {}

    public function export(
        User $user,
        SchoolExcelTemplate $template,
        Classroom $classroom,
        Subject $subject,
        string $topicSummary = ''
    ): string {
        if (! Storage::disk('local')->exists($template->file_path)) {
            throw new RuntimeException('File template sekolah tidak ditemukan di penyimpanan server.');
        }

        $fullPath = Storage::disk('local')->path($template->file_path);
        $spreadsheet = IOFactory::load($fullPath);

        $sheetName = trim((string) $template->sheet_name);
        if ($sheetName !== '' && $spreadsheet->sheetNameExists($sheetName)) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
        } else {
            $sheet = $spreadsheet->getSheet(0);
        }

        if (! $sheet instanceof Worksheet) {
            throw new RuntimeException('Worksheet pada template sekolah tidak dapat dibuka.');
        }

        $report = $this->gradeExportService->buildReportData($user, $classroom, $subject, $topicSummary);
        $components = $report['components'];
        $students = $report['students'];
        $scoreMatrix = $report['scoreMatrix'];
        $summariesMap = $report['summariesMap'];
        $descriptionsMap = $report['descriptionsMap'] ?? [];
        $academicYear = $report['academicYear'];

        // 1. Fill Header Metadata (header_mapping)
        $headerMapping = is_array($template->header_mapping) ? $template->header_mapping : [];
        $academicYearLabel = $academicYear
            ? $academicYear->year_label.' - '.$academicYear->semester
            : '-';

        $headerValues = [
            'school_name' => (string) ($user->school_name ?: '-'),
            'academic_year' => $academicYearLabel,
            'classroom_name' => (string) $classroom->name,
            'subject_name' => (string) $subject->name,
            'kkm' => (float) $subject->kkm,
            'teacher_name' => (string) $user->name,
            'teacher_nip' => (string) ($user->nip_nuptk ?: '-'),
            'principal_name' => (string) ($user->principal_name ?: '-'),
            'principal_nip' => (string) ($user->principal_nip ?: '-'),
        ];

        foreach ($headerValues as $key => $value) {
            $coord = isset($headerMapping[$key]) ? strtoupper(trim((string) $headerMapping[$key])) : '';
            if ($coord === '' || ! preg_match('/^[A-Z]{1,3}[1-9][0-9]{0,3}$/', $coord)) {
                continue;
            }

            if ($key === 'kkm') {
                $sheet->setCellValue($coord, $value);
            } else {
                $this->writeSafeString($sheet, $coord, (string) $value);
            }
        }

        // 2. Fill Student Rows starting at start_row
        $startRow = max(1, (int) $template->start_row);
        $columnMapping = is_array($template->column_mapping) ? $template->column_mapping : [];
        $mappedColumns = $this->collectMappedColumns($columnMapping);

        foreach ($students as $index => $student) {
            $rowNum = $startRow + $index;

            if ($index > 0) {
                foreach ($mappedColumns as $colLetter) {
                    $sheet->duplicateStyle(
                        $sheet->getStyle("{$colLetter}{$startRow}"),
                        "{$colLetter}{$rowNum}"
                    );
                }
            }

            // no
            if ($this->isValidCol($columnMapping['no'] ?? null)) {
                $sheet->setCellValue($columnMapping['no'].$rowNum, $index + 1);
            }

            // student_code (Always explicit string to preserve leading zeros e.g. 00101)
            if ($this->isValidCol($columnMapping['student_code'] ?? null)) {
                $codeVal = $student->student_code !== null && $student->student_code !== ''
                    ? (string) $student->student_code
                    : '';
                $sheet->setCellValueExplicit(
                    $columnMapping['student_code'].$rowNum,
                    $codeVal,
                    DataType::TYPE_STRING
                );
            }

            // student_name (Safe string)
            if ($this->isValidCol($columnMapping['student_name'] ?? null)) {
                $this->writeSafeString(
                    $sheet,
                    $columnMapping['student_name'].$rowNum,
                    (string) $student->full_name
                );
            }

            // gender
            if ($this->isValidCol($columnMapping['gender'] ?? null)) {
                $this->writeSafeString(
                    $sheet,
                    $columnMapping['gender'].$rowNum,
                    (string) ($student->gender ?: '')
                );
            }

            // components (sequentially mapped to active assessment components ordered by sort_order)
            $componentCols = isset($columnMapping['components']) && is_array($columnMapping['components'])
                ? array_values($columnMapping['components'])
                : [];

            foreach ($componentCols as $compIdx => $colLetter) {
                if (! $this->isValidCol($colLetter)) {
                    continue;
                }

                $component = $components->get($compIdx);
                if (! $component) {
                    continue;
                }

                $score = $scoreMatrix[$student->id][$component->id] ?? null;
                if ($score !== null) {
                    $sheet->setCellValue($colLetter.$rowNum, (float) $score);
                } else {
                    $sheet->setCellValue($colLetter.$rowNum, null);
                }
            }

            $summary = $summariesMap[$student->id] ?? null;

            // raw_score
            if ($this->isValidCol($columnMapping['raw_score'] ?? null)) {
                $origScore = $summary['original_score'] ?? null;
                if ($origScore !== null) {
                    $sheet->setCellValue(
                        $columnMapping['raw_score'].$rowNum,
                        $this->formatNumericScore((float) $origScore, (string) $subject->rounding_mode)
                    );
                } else {
                    $sheet->setCellValue($columnMapping['raw_score'].$rowNum, null);
                }
            }

            // remedial_score
            if ($this->isValidCol($columnMapping['remedial_score'] ?? null)) {
                $remScore = $summary['remedial_score'] ?? null;
                if ($remScore !== null) {
                    $sheet->setCellValue($columnMapping['remedial_score'].$rowNum, (float) $remScore);
                } else {
                    $sheet->setCellValue($columnMapping['remedial_score'].$rowNum, null);
                }
            }

            // final_score
            if ($this->isValidCol($columnMapping['final_score'] ?? null)) {
                $finalScore = $summary['final_score'] ?? null;
                if ($finalScore !== null) {
                    $sheet->setCellValue(
                        $columnMapping['final_score'].$rowNum,
                        $this->formatNumericScore((float) $finalScore, (string) $subject->rounding_mode)
                    );
                } else {
                    $sheet->setCellValue($columnMapping['final_score'].$rowNum, null);
                }
            }

            // status
            if ($this->isValidCol($columnMapping['status'] ?? null)) {
                if ($summary !== null) {
                    $statusLabel = ! empty($summary['is_remedial_passed'])
                        ? 'TUNTAS (REMEDIAL)'
                        : str_replace('_', ' ', (string) $summary['status']);
                    $this->writeSafeString($sheet, $columnMapping['status'].$rowNum, $statusLabel);
                }
            }

            // description
            if ($this->isValidCol($columnMapping['description'] ?? null)) {
                $descText = (string) ($descriptionsMap[$student->id]['description'] ?? '');
                $this->writeSafeString($sheet, $columnMapping['description'].$rowNum, $descText);
            }
        }

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false);

        ob_start();
        $writer->save('php://output');
        $content = (string) ob_get_clean();

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $content;
    }

    /**
     * Write string value safely into cell, forcing DataType::TYPE_STRING so values starting with
     * =, +, -, @, \t, \r are NEVER evaluated as Excel formulas (Anti-Formula Injection).
     */
    private function writeSafeString(Worksheet $sheet, string $coord, string $value): void
    {
        $sheet->setCellValueExplicit($coord, $value, DataType::TYPE_STRING);
    }

    private function isValidCol(mixed $col): bool
    {
        return is_string($col) && preg_match('/^[A-Z]{1,3}$/', $col) === 1;
    }

    /**
     * @param  array<string, mixed>  $columnMapping
     * @return list<string>
     */
    private function collectMappedColumns(array $columnMapping): array
    {
        $cols = [];
        foreach (SchoolTemplateService::ALLOWED_SINGLE_COLUMN_KEYS as $key) {
            if ($this->isValidCol($columnMapping[$key] ?? null)) {
                $cols[] = (string) $columnMapping[$key];
            }
        }

        if (isset($columnMapping['components']) && is_array($columnMapping['components'])) {
            foreach ($columnMapping['components'] as $col) {
                if ($this->isValidCol($col)) {
                    $cols[] = (string) $col;
                }
            }
        }

        return array_values(array_unique($cols));
    }

    private function formatNumericScore(float $score, string $roundingMode): float|int
    {
        if ($roundingMode === 'integer') {
            return (int) round($score, 0, PHP_ROUND_HALF_UP);
        }

        return round($score, 2, PHP_ROUND_HALF_UP);
    }
}
