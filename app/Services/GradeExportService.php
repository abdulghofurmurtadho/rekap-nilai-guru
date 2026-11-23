<?php

namespace App\Services;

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
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GradeExportService
{
    public function __construct(
        private readonly GradeCalculationService $gradeService,
    ) {}

    /**
     * Mengumpulkan seluruh data rekap nilai dan statistik kelas untuk export / print.
     *
     * @return array<string, mixed>
     */
    public function buildReportData(User $user, Classroom $classroom, Subject $subject): array
    {
        $classroom->loadMissing('academicYear');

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
        foreach ($students as $student) {
            $summary = $existingSummaries->get($student->id);
            if ($summary) {
                $summariesMap[$student->id] = [
                    'final_score' => $summary->final_score !== null ? (float) $summary->final_score : null,
                    'status' => $summary->status,
                ];
            } else {
                $summariesMap[$student->id] = $this->gradeService->calculateStudentResult(
                    $components,
                    $scoreMatrix[$student->id] ?? [],
                    (float) $subject->kkm,
                    (string) $subject->rounding_mode
                );
            }
        }

        $stats = $this->gradeService->computeClassStats($summariesMap);

        return [
            'user' => $user,
            'classroom' => $classroom,
            'academicYear' => $classroom->academicYear,
            'subject' => $subject,
            'components' => $components,
            'students' => $students,
            'scoreMatrix' => $scoreMatrix,
            'summariesMap' => $summariesMap,
            'stats' => $stats,
        ];
    }

    public function exportXlsx(User $user, Classroom $classroom, Subject $subject): string
    {
        $data = $this->buildReportData($user, $classroom, $subject);
        $components = $data['components'];
        $students = $data['students'];
        $scoreMatrix = $data['scoreMatrix'];
        $summariesMap = $data['summariesMap'];
        $stats = $data['stats'];
        $academicYear = $data['academicYear'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Nilai');

        // Total kolom: No, NIS, Nama, L/P, [komponen...], Nilai Akhir, Status
        $totalCols = 4 + $components->count() + 2;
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
        $sheet->setCellValue('A4', 'Tahun Ajaran');
        $sheet->setCellValue('B4', ': '.$yearText);
        $sheet->setCellValue('A5', 'Kelas');
        $sheet->setCellValue('B5', ': '.$classroom->name);
        $sheet->setCellValue('A6', 'Mata Pelajaran');
        $sheet->setCellValue('B6', ': '.$subject->name.' (KKM: '.number_format((float) $subject->kkm, 2).')');
        $sheet->setCellValue('A7', 'Guru Pengampu');
        $sheet->setCellValue('B7', ': '.$user->name.($user->nip_nuptk ? " (NIP: {$user->nip_nuptk})" : ''));
        $sheet->getStyle('A4:A7')->getFont()->setBold(true);

        // Header Tabel (Baris 9)
        $headerRow = 9;
        $colIdx = 1;
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'No');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'NIS / Kode');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'Nama Siswa');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'L/P');

        foreach ($components as $comp) {
            $label = $comp->name.' ('.rtrim(rtrim(number_format((float) $comp->weight_percentage, 2, '.', ''), '0'), '.').'%)';
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, $label);
        }

        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'Nilai Akhir');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$headerRow, 'Status KKM');

        $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '312E81'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        // Baris Data Siswa
        $currentRow = $headerRow + 1;
        $decimals = $this->decimalsForMode((string) $subject->rounding_mode);

        foreach ($students as $index => $student) {
            $colIdx = 1;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$currentRow, $index + 1);
            // Force NIS sebagai STRING agar leading zero tidak hilang
            $sheet->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($colIdx++).$currentRow,
                (string) $student->student_code,
                DataType::TYPE_STRING
            );
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$currentRow, $student->full_name);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIdx++).$currentRow, $student->gender ?: '-');

            foreach ($components as $comp) {
                $val = $scoreMatrix[$student->id][$comp->id] ?? null;
                $cellCoord = Coordinate::stringFromColumnIndex($colIdx++).$currentRow;
                if ($val !== null) {
                    $sheet->setCellValue($cellCoord, $val);
                } else {
                    $sheet->setCellValue($cellCoord, '-');
                }
            }

            $summary = $summariesMap[$student->id] ?? ['final_score' => null, 'status' => 'BELUM_LENGKAP'];
            $finalCoord = Coordinate::stringFromColumnIndex($colIdx++).$currentRow;
            $statusCoord = Coordinate::stringFromColumnIndex($colIdx++).$currentRow;

            if ($summary['final_score'] !== null) {
                $sheet->setCellValue($finalCoord, round((float) $summary['final_score'], $decimals));
            } else {
                $sheet->setCellValue($finalCoord, '-');
            }

            $statusLabel = str_replace('_', ' ', $summary['status']);
            $sheet->setCellValue($statusCoord, $statusLabel);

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

        // Ringkasan Statistik Kelas
        $statStartRow = $lastDataRow + 2;
        $sheet->setCellValue("A{$statStartRow}", 'RINGKASAN STATISTIK KELAS');
        $sheet->getStyle("A{$statStartRow}")->getFont()->setBold(true);

        $statRows = [
            ['Rata-rata Kelas', $stats['average'] !== null ? number_format($stats['average'], 2) : '-'],
            ['Nilai Tertinggi', $stats['highest'] !== null ? number_format($stats['highest'], 2) : '-'],
            ['Nilai Terendah', $stats['lowest'] !== null ? number_format($stats['lowest'], 2) : '-'],
            ['Jumlah Tuntas', $stats['tuntas_count'].' siswa'],
            ['Jumlah Remedial', $stats['remedial_count'].' siswa'],
            ['Belum Lengkap', $stats['incomplete_count'].' siswa'],
            ['Persentase Ketuntasan', number_format($stats['tuntas_percentage'], 1).'%'],
        ];

        $r = $statStartRow + 1;
        foreach ($statRows as [$label, $val]) {
            $sheet->setCellValue("A{$r}", $label);
            $sheet->setCellValue("C{$r}", $val);
            $r++;
        }

        // Blok Tanda Tangan
        $signRow = $r + 2;
        $rightCol = Coordinate::stringFromColumnIndex(max(4, $totalCols - 1));
        $sheet->setCellValue("A{$signRow}", 'Mengetahui,');
        $sheet->setCellValue("A".($signRow + 1), 'Kepala Sekolah');
        $sheet->setCellValue("A".($signRow + 5), $user->principal_name ?: '(Nama Kepala Sekolah)');
        $sheet->setCellValue("A".($signRow + 6), 'NIP. '.($user->principal_nip ?: '-'));

        $sheet->setCellValue("{$rightCol}".($signRow + 1), 'Guru Mata Pelajaran');
        $sheet->setCellValue("{$rightCol}".($signRow + 5), $user->name);
        $sheet->setCellValue("{$rightCol}".($signRow + 6), 'NIP. '.($user->nip_nuptk ?: '-'));

        $sheet->getStyle("A".($signRow + 5))->getFont()->setBold(true);
        $sheet->getStyle("{$rightCol}".($signRow + 5))->getFont()->setBold(true);

        // Lebar kolom otomatis & rapi
        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(16);
        $sheet->getColumnDimension('C')->setWidth(28);
        $sheet->getColumnDimension('D')->setWidth(8);
        for ($i = 5; $i <= $totalCols; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(16);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    public function exportCsv(User $user, Classroom $classroom, Subject $subject): string
    {
        $data = $this->buildReportData($user, $classroom, $subject);
        $components = $data['components'];
        $students = $data['students'];
        $scoreMatrix = $data['scoreMatrix'];
        $summariesMap = $data['summariesMap'];
        $stats = $data['stats'];
        $academicYear = $data['academicYear'];
        $decimals = $this->decimalsForMode((string) $subject->rounding_mode);

        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM agar Excel membaca karakter dengan rapi
        fwrite($handle, "\xEF\xBB\xBF");

        $yearText = $academicYear ? "{$academicYear->year_label} ({$academicYear->semester})" : '-';
        fputcsv($handle, ['REKAP NILAI SISWA']);
        fputcsv($handle, ['Sekolah', $user->school_name ?: '-']);
        fputcsv($handle, ['Tahun Ajaran', $yearText]);
        fputcsv($handle, ['Kelas', $classroom->name]);
        fputcsv($handle, ['Mata Pelajaran', $subject->name, 'KKM', number_format((float) $subject->kkm, 2)]);
        fputcsv($handle, []);

        $headers = ['No', 'NIS', 'Nama Siswa', 'L/P'];
        foreach ($components as $comp) {
            $headers[] = $comp->name.' ('.rtrim(rtrim(number_format((float) $comp->weight_percentage, 2, '.', ''), '0'), '.').'%)';
        }
        $headers[] = 'Nilai Akhir';
        $headers[] = 'Status KKM';
        fputcsv($handle, $headers);

        foreach ($students as $index => $student) {
            $row = [
                $index + 1,
                (string) $student->student_code,
                $student->full_name,
                $student->gender ?: '-',
            ];

            foreach ($components as $comp) {
                $val = $scoreMatrix[$student->id][$comp->id] ?? null;
                $row[] = $val !== null ? $val : '';
            }

            $summary = $summariesMap[$student->id] ?? ['final_score' => null, 'status' => 'BELUM_LENGKAP'];
            $row[] = $summary['final_score'] !== null ? number_format((float) $summary['final_score'], $decimals, '.', '') : '';
            $row[] = $summary['status'];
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

    private function decimalsForMode(string $mode): int
    {
        return match ($mode) {
            'nearest_int' => 0,
            'decimal_1' => 1,
            default => 2,
        };
    }
}
