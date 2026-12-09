<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\SchoolExcelTemplate;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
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
        $userId = (int) $user->id;
        if (
            (int) $template->user_id !== $userId
            || (int) $classroom->user_id !== $userId
            || (int) $subject->user_id !== $userId
        ) {
            abort(404);
        }

        if (
            ! str_starts_with((string) $template->file_path, "school_templates/{$userId}/")
            || str_contains((string) $template->file_path, '..')
            || ! Storage::disk('local')->exists($template->file_path)
        ) {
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

        // 2. Inspect start_row before row manipulation: capture built-in formulas & styles
        $startRow = max(1, (int) $template->start_row);
        $oldCount = max(1, (int) ($template->sample_row_count ?: 1));
        $newCount = $students->count();

        $columnMapping = is_array($template->column_mapping) ? $template->column_mapping : [];
        $mappedColumns = $this->collectMappedColumns($columnMapping);

        $maxColIndex = min(26, max(1, Coordinate::columnIndexFromString($sheet->getHighestColumn())));
        $allTableCols = [];
        for ($c = 1; $c <= $maxColIndex; $c++) {
            $allTableCols[] = Coordinate::stringFromColumnIndex($c);
        }
        $columnsToStyle = array_values(array_unique(array_merge($allTableCols, $mappedColumns)));

        // Capture any Excel formula present on startRow across table columns
        $formulaTemplates = [];
        foreach ($columnsToStyle as $colLetter) {
            $cellVal = $sheet->getCell("{$colLetter}{$startRow}")->getValue();
            if (is_string($cellVal) && str_starts_with($cellVal, '=')) {
                $formulaTemplates[$colLetter] = $cellVal;
            }
        }

        $baseRowHeight = $sheet->getRowDimension($startRow)->getRowHeight();

        // 3. Clear old sample student values across oldCount rows (for non-formula cells)
        for ($i = 0; $i < $oldCount; $i++) {
            $r = $startRow + $i;
            foreach ($columnsToStyle as $colLetter) {
                if (! isset($formulaTemplates[$colLetter])) {
                    $sheet->setCellValue("{$colLetter}{$r}", null);
                }
            }
        }

        // 4. Dynamically adjust row count so footer / signature block shifts down or up cleanly
        if ($newCount > $oldCount) {
            $rowsToInsert = $newCount - $oldCount;
            $sheet->insertNewRowBefore($startRow + $oldCount, $rowsToInsert);
        } elseif ($newCount < $oldCount && $newCount > 0) {
            $rowsToRemove = $oldCount - $newCount;
            $sheet->removeRow($startRow + $newCount, $rowsToRemove);
        }

        // 5. Populate Student Rows starting at start_row
        foreach ($students as $index => $student) {
            $rowNum = $startRow + $index;

            if ($index > 0) {
                if ($baseRowHeight > 0) {
                    $sheet->getRowDimension($rowNum)->setRowHeight($baseRowHeight);
                }
                foreach ($columnsToStyle as $colLetter) {
                    $sheet->duplicateStyle(
                        $sheet->getStyle("{$colLetter}{$startRow}"),
                        "{$colLetter}{$rowNum}"
                    );
                }
            }

            // Re-apply and shift built-in Excel formulas for this row
            foreach ($formulaTemplates as $colLetter => $baseFormula) {
                $shiftedFormula = $this->shiftFormulaRowReferences($baseFormula, $startRow, $rowNum);
                $sheet->setCellValue("{$colLetter}{$rowNum}", $shiftedFormula);
            }

            // no
            $noCol = $columnMapping['no'] ?? null;
            if ($this->isValidCol($noCol) && ! isset($formulaTemplates[$noCol])) {
                $sheet->setCellValue($noCol.$rowNum, $index + 1);
            }

            // student_code (Always explicit string to preserve leading zeros e.g. 00101)
            $codeCol = $columnMapping['student_code'] ?? null;
            if ($this->isValidCol($codeCol) && ! isset($formulaTemplates[$codeCol])) {
                $codeVal = $student->student_code !== null && $student->student_code !== ''
                    ? (string) $student->student_code
                    : '';
                $sheet->setCellValueExplicit(
                    $codeCol.$rowNum,
                    $codeVal,
                    DataType::TYPE_STRING
                );
            }

            // student_name (Safe string)
            $nameCol = $columnMapping['student_name'] ?? null;
            if ($this->isValidCol($nameCol) && ! isset($formulaTemplates[$nameCol])) {
                $this->writeSafeString(
                    $sheet,
                    $nameCol.$rowNum,
                    (string) $student->full_name
                );
            }

            // gender
            $genderCol = $columnMapping['gender'] ?? null;
            if ($this->isValidCol($genderCol) && ! isset($formulaTemplates[$genderCol])) {
                $this->writeSafeString(
                    $sheet,
                    $genderCol.$rowNum,
                    (string) ($student->gender ?: '')
                );
            }

            // components (sequentially mapped to active assessment components ordered by sort_order)
            $componentCols = isset($columnMapping['components']) && is_array($columnMapping['components'])
                ? array_values($columnMapping['components'])
                : [];

            foreach ($componentCols as $compIdx => $colLetter) {
                if (! $this->isValidCol($colLetter) || isset($formulaTemplates[$colLetter])) {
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
            $rawCol = $columnMapping['raw_score'] ?? null;
            if ($this->isValidCol($rawCol) && ! isset($formulaTemplates[$rawCol])) {
                $origScore = $summary['original_score'] ?? null;
                if ($origScore !== null) {
                    $sheet->setCellValue(
                        $rawCol.$rowNum,
                        $this->formatNumericScore((float) $origScore, (string) $subject->rounding_mode)
                    );
                } else {
                    $sheet->setCellValue($rawCol.$rowNum, null);
                }
            }

            // remedial_score
            $remCol = $columnMapping['remedial_score'] ?? null;
            if ($this->isValidCol($remCol) && ! isset($formulaTemplates[$remCol])) {
                $remScore = $summary['remedial_score'] ?? null;
                if ($remScore !== null) {
                    $sheet->setCellValue($remCol.$rowNum, (float) $remScore);
                } else {
                    $sheet->setCellValue($remCol.$rowNum, null);
                }
            }

            // final_score (Skip if teacher's template already has a formula in this column!)
            $finalCol = $columnMapping['final_score'] ?? null;
            if ($this->isValidCol($finalCol) && ! isset($formulaTemplates[$finalCol])) {
                $finalScore = $summary['final_score'] ?? null;
                if ($finalScore !== null) {
                    $sheet->setCellValue(
                        $finalCol.$rowNum,
                        $this->formatNumericScore((float) $finalScore, (string) $subject->rounding_mode)
                    );
                } else {
                    $sheet->setCellValue($finalCol.$rowNum, null);
                }
            }

            // status (Skip if teacher's template already has a formula in this column!)
            $statusCol = $columnMapping['status'] ?? null;
            if ($this->isValidCol($statusCol) && ! isset($formulaTemplates[$statusCol])) {
                if ($summary !== null) {
                    $statusLabel = ! empty($summary['is_remedial_passed'])
                        ? 'TUNTAS (REMEDIAL)'
                        : str_replace('_', ' ', (string) $summary['status']);
                    $this->writeSafeString($sheet, $statusCol.$rowNum, $statusLabel);
                }
            }

            // description
            $descCol = $columnMapping['description'] ?? null;
            if ($this->isValidCol($descCol) && ! isset($formulaTemplates[$descCol])) {
                $descText = (string) ($descriptionsMap[$student->id]['description'] ?? '');
                $this->writeSafeString($sheet, $descCol.$rowNum, $descText);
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
     * Shift relative row references in an Excel formula from $fromRow to $toRow.
     * For example: "=AVERAGE(E12:G12)" from row 12 to row 15 becomes "=AVERAGE(E15:G15)",
     * while preserving absolute row references such as "$E$12" or "E$12".
     */
    public function shiftFormulaRowReferences(string $formula, int $fromRow, int $toRow): string
    {
        if ($fromRow === $toRow) {
            return $formula;
        }

        $pattern = '/(\$?[A-Z]{1,3})('.preg_quote((string) $fromRow, '/').')(?![0-9])/';

        return (string) preg_replace_callback($pattern, function (array $matches) use ($toRow): string {
            return $matches[1].$toRow;
        }, $formula);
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
