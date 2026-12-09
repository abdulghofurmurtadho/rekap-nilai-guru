<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\GradeSummary;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Subject;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GradeExportService
{
    public function __construct(
        private readonly GradeCalculationService $gradeService,
        private readonly ReportDescriptionService $descriptionService,
    ) {}

    /**
     * Mengumpulkan seluruh data rekap nilai, remedial, deskripsi rapor, dan statistik kelas.
     *
     * @return array<string, mixed>
     */
    public function buildReportData(
        User $user,
        Classroom $classroom,
        Subject $subject,
        string $topicSummary = ''
    ): array {
        if ((int) $classroom->user_id !== (int) $user->id || (int) $subject->user_id !== (int) $user->id) {
            abort(404);
        }

        $academicYear = AcademicYear::withTrashed()
            ->where('user_id', $user->id)
            ->find($classroom->academic_year_id);

        $components = AssessmentComponent::ownedBy($user->id)
            ->where('class_id', $classroom->id)
            ->where('subject_id', $subject->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $students = Student::ownedBy($user->id)
            ->where('class_id', $classroom->id)
            ->orderBy('full_name')
            ->get();

        $studentIds = $students->pluck('id')->all();
        $componentIds = $components->pluck('id')->all();

        $scores = StudentScore::ownedBy($user->id)
            ->whereIn('student_id', $studentIds)
            ->whereIn('component_id', $componentIds)
            ->get();

        $scoreMatrix = [];
        foreach ($scores as $scoreRow) {
            $scoreMatrix[$scoreRow->student_id][$scoreRow->component_id] = $scoreRow->score !== null
                ? (float) $scoreRow->score
                : null;
        }

        $existingSummaries = GradeSummary::ownedBy($user->id)
            ->whereIn('student_id', $studentIds)
            ->where('subject_id', $subject->id)
            ->where('academic_year_id', $classroom->academic_year_id)
            ->get()
            ->keyBy('student_id');

        $summariesMap = [];
        $descriptionsMap = [];
        $hasRemedialData = false;
        $cleanTopic = trim($topicSummary);

        foreach ($students as $student) {
            $summary = $existingSummaries->get($student->id);
            if ($summary) {
                $originalScore = $summary->original_score !== null
                    ? (float) $summary->original_score
                    : ($summary->final_score !== null ? (float) $summary->final_score : null);
                $remedialScore = $summary->remedial_score !== null ? (float) $summary->remedial_score : null;
                if ($remedialScore !== null) {
                    $hasRemedialData = true;
                }

                $summariesMap[$student->id] = [
                    'original_score' => $originalScore,
                    'remedial_score' => $remedialScore,
                    'remedial_rule' => $summary->remedial_rule,
                    'final_score' => $summary->final_score !== null ? (float) $summary->final_score : null,
                    'status' => $summary->status,
                    'is_remedial_passed' => (bool) $summary->is_remedial_passed,
                ];
            } else {
                $summariesMap[$student->id] = $this->gradeService->calculateStudentResult(
                    $components,
                    $scoreMatrix[$student->id] ?? [],
                    (float) $subject->kkm,
                    (string) $subject->rounding_mode
                );
            }

            if ($cleanTopic !== '') {
                $descriptionsMap[$student->id] = $this->descriptionService->generate(
                    $student->full_name,
                    $summariesMap[$student->id]['final_score'],
                    (float) $subject->kkm,
                    $subject->name,
                    $cleanTopic
                );
            }
        }

        $stats = $this->gradeService->computeClassStats($summariesMap);

        return [
            'user' => $user,
            'classroom' => $classroom,
            'academicYear' => $academicYear,
            'subject' => $subject,
            'components' => $components,
            'students' => $students,
            'scoreMatrix' => $scoreMatrix,
            'summariesMap' => $summariesMap,
            'descriptionsMap' => $descriptionsMap,
            'topicSummary' => $cleanTopic,
            'hasRemedialData' => $hasRemedialData,
            'stats' => $stats,
        ];
    }

    public function exportXlsx(User $user, Classroom $classroom, Subject $subject, string $topicSummary = ''): string
    {
        $data = $this->buildReportData($user, $classroom, $subject, $topicSummary);
        $components = $data['components'];
        $students = $data['students'];
        $scoreMatrix = $data['scoreMatrix'];
        $summariesMap = $data['summariesMap'];
        $descriptionsMap = $data['descriptionsMap'];
        $hasRemedialData = (bool) $data['hasRemedialData'];
        $includeDescription = $data['topicSummary'] !== '';
        $stats = $data['stats'];
        $academicYear = $data['academicYear'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Nilai');

        // Total kolom: No, NIS, Nama, L/P, [komponen...], [Nilai Murni, Remedial], Nilai Akhir, Status, [Deskripsi]
        $extraCols = ($hasRemedialData ? 2 : 0) + ($includeDescription ? 1 : 0);
        $totalCols = 4 + $components->count() + 2 + $extraCols;
        $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);

        // Kop Identitas Sekolah
        $sheet->setCellValue('A1', 'REKAP NILAI SISWA');
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1E1B4B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $schoolName = $user->school_name ?: 'SEKOLAH BELUM DIATUR';
        $sheet->setCellValue('A2', strtoupper($schoolName));
        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '334155']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $yearText = $academicYear ? "{$academicYear->year_label} ({$academicYear->semester})" : '-';
        $metaRows = [
            4 => ['Tahun Ajaran', ': '.$yearText],
            5 => ['Kelas', ': '.$classroom->name],
            6 => ['Mata Pelajaran', ': '.$subject->name.' (KKM: '.number_format((float) $subject->kkm, 2).')'],
            7 => ['Guru Pengampu', ': '.$user->name.($user->nip_nuptk ? " (NIP: {$user->nip_nuptk})" : '')],
        ];

        foreach ($metaRows as $rowIdx => [$label, $value]) {
            $sheet->mergeCells("A{$rowIdx}:B{$rowIdx}");
            $sheet->setCellValue("A{$rowIdx}", $label);
            $sheet->getStyle("A{$rowIdx}:B{$rowIdx}")->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->mergeCells("C{$rowIdx}:{$lastColLetter}{$rowIdx}");
            $sheet->setCellValue("C{$rowIdx}", $value);
            $sheet->getStyle("C{$rowIdx}:{$lastColLetter}{$rowIdx}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER);
        }

        // Header Tabel (Baris 9)
        $headerRow = 9;
        $colIdx = 1;
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'No');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'NIS / Kode');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'Nama Siswa');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'L/P');

        $compStartIndex = $colIdx;
        foreach ($components as $comp) {
            $label = $comp->name.' ('.rtrim(rtrim(number_format((float) $comp->weight_percentage, 2, '.', ''), '0'), '.').'%)';
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, $label);
        }
        $compEndIndex = $colIdx - 1;

        $origColIndex = null;
        $remColIndex = null;
        if ($hasRemedialData) {
            $origColIndex = $colIdx;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'Nilai Murni');
            $remColIndex = $colIdx;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'Nilai Remedial');
        }

        $finalColIndex = $colIdx;
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'Nilai Akhir');
        $statusColIndex = $colIdx;
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'Status KKM');

        $descColIndex = null;
        if ($includeDescription) {
            $descColIndex = $colIdx;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'Deskripsi Rapor');
        }

        $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '312E81'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(28);

        // Baris Data Siswa
        $currentRow = $headerRow + 1;
        $decimals = $this->decimalsForMode((string) $subject->rounding_mode);
        $maxCodeLen = 10;
        $maxNameLen = 20;

        foreach ($students as $index => $student) {
            $colIdx = 1;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$currentRow, $index + 1);
            $codeStr = (string) $student->student_code;
            $maxCodeLen = max($maxCodeLen, mb_strlen($codeStr));
            $sheet->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($colIdx++).$currentRow,
                $codeStr,
                DataType::TYPE_STRING
            );
            $nameStr = (string) $student->full_name;
            $maxNameLen = max($maxNameLen, mb_strlen($nameStr));
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$currentRow, $nameStr);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$currentRow, $student->gender ?: '-');

            foreach ($components as $comp) {
                $val = $scoreMatrix[$student->id][$comp->id] ?? null;
                $cellCoord = Coordinate::stringFromColumnIndex($colIdx++).$currentRow;
                $sheet->setCellValue($cellCoord, $val !== null ? $val : '-');
            }

            $summary = $summariesMap[$student->id] ?? [
                'original_score' => null,
                'remedial_score' => null,
                'final_score' => null,
                'status' => 'BELUM_LENGKAP',
                'is_remedial_passed' => false,
            ];

            if ($hasRemedialData) {
                $origCoord = Coordinate::stringFromColumnIndex($colIdx++).$currentRow;
                $remCoord = Coordinate::stringFromColumnIndex($colIdx++).$currentRow;
                $sheet->setCellValue($origCoord, $summary['original_score'] !== null ? round((float) $summary['original_score'], $decimals) : '-');
                $sheet->setCellValue($remCoord, $summary['remedial_score'] !== null ? round((float) $summary['remedial_score'], $decimals) : '-');
            }

            $finalCoord = Coordinate::stringFromColumnIndex($colIdx++).$currentRow;
            $statusCoord = Coordinate::stringFromColumnIndex($colIdx++).$currentRow;

            $sheet->setCellValue($finalCoord, $summary['final_score'] !== null ? round((float) $summary['final_score'], $decimals) : '-');

            $statusLabel = ! empty($summary['is_remedial_passed'])
                ? 'TUNTAS (REMEDIAL)'
                : str_replace('_', ' ', $summary['status']);
            $sheet->setCellValue($statusCoord, $statusLabel);

            if ($includeDescription) {
                $descCoord = Coordinate::stringFromColumnIndex($colIdx++).$currentRow;
                $descText = $descriptionsMap[$student->id]['description'] ?? '-';
                $sheet->setCellValueExplicit($descCoord, $descText !== '' ? $descText : '-', DataType::TYPE_STRING);
            }

            $sheet->getRowDimension($currentRow)->setRowHeight($includeDescription ? 34 : 20);
            $currentRow++;
        }

        $lastDataRow = max($headerRow, $currentRow - 1);
        $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$lastDataRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);

        // Perataan isi tabel
        if ($lastDataRow > $headerRow) {
            $firstDataRow = $headerRow + 1;
            $sheet->getStyle("A{$firstDataRow}:{$lastColLetter}{$lastDataRow}")->getAlignment()
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->getStyle("C{$firstDataRow}:C{$lastDataRow}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setIndent(1);

            if ($descColIndex !== null) {
                $descColLetter = Coordinate::stringFromColumnIndex($descColIndex);
                $sheet->getStyle("{$descColLetter}{$firstDataRow}:{$descColLetter}{$lastDataRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);
            }
        }

        // Ringkasan Statistik Kelas
        $statStartRow = $lastDataRow + 2;
        $sheet->mergeCells("A{$statStartRow}:C{$statStartRow}");
        $sheet->setCellValue("A{$statStartRow}", 'RINGKASAN STATISTIK KELAS');
        $sheet->getStyle("A{$statStartRow}")->getFont()->setBold(true);

        $statRows = [
            ['Rata-rata Kelas', $stats['average'], '0.00'],
            ['Nilai Tertinggi', $stats['highest'], '0.00'],
            ['Nilai Terendah', $stats['lowest'], '0.00'],
            ['Jumlah Tuntas', $stats['tuntas_count'], '0" siswa"'],
            ['Jumlah Remedial', $stats['remedial_count'], '0" siswa"'],
            ['Belum Lengkap', $stats['incomplete_count'], '0" siswa"'],
            ['Persentase Ketuntasan', $stats['tuntas_percentage'] / 100.0, '0.0%'],
        ];

        $r = $statStartRow + 1;
        foreach ($statRows as [$label, $val, $numFormat]) {
            $sheet->mergeCells("A{$r}:B{$r}");
            $sheet->setCellValue("A{$r}", $label);
            $sheet->getStyle("A{$r}:B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

            if ($val === null) {
                $sheet->setCellValue("C{$r}", '-');
            } else {
                $sheet->setCellValueExplicit("C{$r}", $val, DataType::TYPE_NUMERIC);
                $sheet->getStyle("C{$r}")->getNumberFormat()->setFormatCode($numFormat);
            }
            $sheet->getStyle("C{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $r++;
        }

        // Blok Tanda Tangan (Kiri: merge A:C; Kanan: merge 2 kolom paling kanan tabel)
        $signRow = $r + 2;
        $rightStartCol = Coordinate::stringFromColumnIndex(max(4, $totalCols - 1));
        $rightEndCol = $lastColLetter;

        $leftSignLines = [
            $signRow => ['Mengetahui,', false],
            $signRow + 1 => ['Kepala Sekolah', false],
            $signRow + 5 => [$user->principal_name ?: '(Nama Kepala Sekolah)', true],
            $signRow + 6 => ['NIP. '.($user->principal_nip ?: '-'), false],
        ];

        foreach ($leftSignLines as $rowLine => [$text, $isName]) {
            $sheet->mergeCells("A{$rowLine}:C{$rowLine}");
            $sheet->setCellValue("A{$rowLine}", $text);
            $sheet->getStyle("A{$rowLine}:C{$rowLine}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if ($isName) {
                $sheet->getStyle("A{$rowLine}")->getFont()->setBold(true)->setUnderline(Font::UNDERLINE_SINGLE);
            }
        }

        $rightSignLines = [
            $signRow + 1 => ['Guru Mata Pelajaran', false],
            $signRow + 5 => [$user->name, true],
            $signRow + 6 => ['NIP. '.($user->nip_nuptk ?: '-'), false],
        ];

        foreach ($rightSignLines as $rowLine => [$text, $isName]) {
            $sheet->mergeCells("{$rightStartCol}{$rowLine}:{$rightEndCol}{$rowLine}");
            $sheet->setCellValue("{$rightStartCol}{$rowLine}", $text);
            $sheet->getStyle("{$rightStartCol}{$rowLine}:{$rightEndCol}{$rowLine}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if ($isName) {
                $sheet->getStyle("{$rightStartCol}{$rowLine}")->getFont()->setBold(true)->setUnderline(Font::UNDERLINE_SINGLE);
            }
        }

        // Lebar kolom proporsional dengan padding ekstra
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(max(15, $maxCodeLen + 4));
        $sheet->getColumnDimension('C')->setWidth(max(28, $maxNameLen + 4));
        $sheet->getColumnDimension('D')->setWidth(8);

        for ($i = $compStartIndex; $i <= $compEndIndex; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(18);
        }

        if ($origColIndex !== null) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($origColIndex))->setWidth(14);
        }
        if ($remColIndex !== null) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($remColIndex))->setWidth(15);
        }

        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($finalColIndex))->setWidth(15);
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($statusColIndex))->setWidth(20);

        if ($descColIndex !== null) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($descColIndex))->setWidth(44);
        }

        // Keamanan: netralisasi semua sel berawalan karakter formula (=, +, -, @, tab, CR) menjadi TEKS aman
        foreach ($sheet->getCoordinates() as $coordinate) {
            $cell = $sheet->getCell($coordinate);
            $val = $cell->getValue();
            if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                $strVal = (string) $val;
                $cell->setValueExplicit("'".$strVal, DataType::TYPE_STRING);
            } elseif (
                is_string($val)
                && $val !== ''
                && $val !== '-'
                && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)
            ) {
                $cell->setValueExplicit("'".$val, DataType::TYPE_STRING);
            }
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    public function exportCsv(User $user, Classroom $classroom, Subject $subject, string $topicSummary = ''): string
    {
        $data = $this->buildReportData($user, $classroom, $subject, $topicSummary);
        $components = $data['components'];
        $students = $data['students'];
        $scoreMatrix = $data['scoreMatrix'];
        $summariesMap = $data['summariesMap'];
        $descriptionsMap = $data['descriptionsMap'];
        $hasRemedialData = (bool) $data['hasRemedialData'];
        $includeDescription = $data['topicSummary'] !== '';
        $stats = $data['stats'];
        $academicYear = $data['academicYear'];
        $decimals = $this->decimalsForMode((string) $subject->rounding_mode);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");

        $yearText = $academicYear ? "{$academicYear->year_label} ({$academicYear->semester})" : '-';
        fputcsv($handle, ['REKAP NILAI SISWA']);
        fputcsv($handle, ['Sekolah', $this->csvSafe($user->school_name ?: '-')]);
        fputcsv($handle, ['Tahun Ajaran', $this->csvSafe($yearText)]);
        fputcsv($handle, ['Kelas', $this->csvSafe($classroom->name)]);
        fputcsv($handle, ['Mata Pelajaran', $this->csvSafe($subject->name), 'KKM', number_format((float) $subject->kkm, 2)]);
        fputcsv($handle, []);

        $headers = ['No', 'NIS', 'Nama Siswa', 'L/P'];
        foreach ($components as $comp) {
            $headers[] = $this->csvSafe($comp->name).' ('.rtrim(rtrim(number_format((float) $comp->weight_percentage, 2, '.', ''), '0'), '.').'%)';
        }
        if ($hasRemedialData) {
            $headers[] = 'Nilai Murni';
            $headers[] = 'Nilai Remedial';
        }
        $headers[] = 'Nilai Akhir';
        $headers[] = 'Status KKM';
        if ($includeDescription) {
            $headers[] = 'Deskripsi Rapor';
        }
        fputcsv($handle, $headers);

        foreach ($students as $index => $student) {
            $row = [
                $index + 1,
                $this->csvSafe((string) $student->student_code),
                $this->csvSafe((string) $student->full_name),
                $student->gender ?: '-',
            ];

            foreach ($components as $comp) {
                $val = $scoreMatrix[$student->id][$comp->id] ?? null;
                $row[] = $val !== null ? $val : '';
            }

            $summary = $summariesMap[$student->id] ?? [
                'original_score' => null,
                'remedial_score' => null,
                'final_score' => null,
                'status' => 'BELUM_LENGKAP',
                'is_remedial_passed' => false,
            ];

            if ($hasRemedialData) {
                $row[] = $summary['original_score'] !== null ? number_format((float) $summary['original_score'], $decimals, '.', '') : '';
                $row[] = $summary['remedial_score'] !== null ? number_format((float) $summary['remedial_score'], $decimals, '.', '') : '';
            }

            $row[] = $summary['final_score'] !== null ? number_format((float) $summary['final_score'], $decimals, '.', '') : '';
            $row[] = ! empty($summary['is_remedial_passed']) ? 'TUNTAS (REMEDIAL)' : $summary['status'];

            if ($includeDescription) {
                $row[] = $this->csvSafe((string) ($descriptionsMap[$student->id]['description'] ?? ''));
            }

            fputcsv($handle, $row);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['RINGKASAN STATISTIK KELAS']);
        fputcsv($handle, ['Rata-rata Kelas', $stats['average'] !== null ? number_format($stats['average'], 2) : '-']);
        fputcsv($handle, ['Nilai Tertinggi', $stats['highest'] !== null ? number_format($stats['highest'], 2) : '-']);
        fputcsv($handle, ['Nilai Terendah', $stats['lowest'] !== null ? number_format($stats['lowest'], 2) : '-']);
        fputcsv($handle, ['Jumlah Tuntas', $stats['tuntas_count']]);
        fputcsv($handle, ['Jumlah Remedial', $stats['remedial_count']]);
        fputcsv($handle, ['Persentase Ketuntasan', number_format($stats['tuntas_percentage'], 1).'%']);

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Mencegah CSV/Formula Injection: awali dengan apostrof bila diawali karakter formula.
     */
    private function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function decimalsForMode(string $mode): int
    {
        return match ($mode) {
            'nearest_int' => 0,
            'decimal_1' => 1,
            default => 2,
        };
    }
}
