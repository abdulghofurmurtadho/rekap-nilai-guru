<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelTemplateAnalyzerService
{
    /**
     * Analyze an uploaded .xlsx file (even one already filled with sample students)
     * and auto-detect header_row, start_row, sample_row_count, column_mapping, header_mapping,
     * component names, and a human-friendly summary.
     *
     * @return array{
     *     start_row: int,
     *     sample_row_count: int,
     *     header_mapping: array<string, string>,
     *     column_mapping: array<string, mixed>,
     *     component_names: list<string>,
     *     detected_summary: string
     * }
     */
    public function analyze(UploadedFile $file, ?string $sheetName = null): array
    {
        $realPath = $file->getRealPath();
        SchoolTemplateService::assertSafeZipArchive($realPath);

        $reader = IOFactory::createReader('Xlsx');
        $spreadsheet = $reader->load($realPath);

        if ($sheetName !== null && $sheetName !== '' && $spreadsheet->sheetNameExists($sheetName)) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
        } else {
            $sheet = $spreadsheet->getSheet(0);
        }

        if (! $sheet instanceof Worksheet) {
            $sheet = $spreadsheet->getActiveSheet();
        }

        $highestRow = min(150, max(1, (int) $sheet->getHighestRow()));
        $scanMaxRow = min(50, $highestRow);
        $maxColIndex = min(26, max(1, Coordinate::columnIndexFromString($sheet->getHighestColumn())));

        // 1. Detect table header_row by scanning rows 1..50 for Indonesian gradebook keywords
        $headerRow = null;
        $bestScore = 0;

        for ($r = 1; $r <= $scanMaxRow; $r++) {
            $rowScore = 0;
            $hasNameKeyword = false;

            for ($c = 1; $c <= $maxColIndex; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $text = $this->normalizeCellText($sheet, "{$colLetter}{$r}");
                if ($text === '') {
                    continue;
                }

                if ($this->matchesAny($text, ['nama siswa', 'nama peserta didik', 'peserta didik', 'nama murid', 'nama'])) {
                    $rowScore += 4;
                    $hasNameKeyword = true;
                } elseif ($this->matchesAny($text, ['no', 'no.', 'nomor', 'urut'])) {
                    $rowScore += 2;
                } elseif ($this->matchesAny($text, ['nis', 'nisn', 'no induk', 'nomor induk', 'nis/nisn', 'kode'])) {
                    $rowScore += 3;
                } elseif ($this->matchesAny($text, ['l/p', 'jk', 'jenis kelamin', 'kelamin', 'gender'])) {
                    $rowScore += 2;
                } elseif ($this->matchesAny($text, ['nilai akhir', 'na', 'rata-rata', 'rerata', 'nilai rapor', 'rapor', 'akhir'])) {
                    $rowScore += 2;
                } elseif ($this->matchesAny($text, ['status', 'ket', 'keterangan', 'tuntas', 'kelulusan', 'predikat'])) {
                    $rowScore += 2;
                } elseif ($this->matchesAny($text, ['tugas', 'uh', 'ph', 'uts', 'pts', 'uas', 'pas', 'sumatif', 'formatif', 'kd', 'tp'])) {
                    $rowScore += 1;
                }
            }

            if ($hasNameKeyword && $rowScore > $bestScore) {
                $bestScore = $rowScore;
                $headerRow = $r;
            }
        }

        // Default fallback if no explicit header row keywords found
        if ($headerRow === null) {
            $headerRow = 11;
        }

        // Check vertical merged cells on header_row to determine if header spans multiple rows (e.g. rows 10..11)
        $maxHeaderRow = $headerRow;
        foreach ($sheet->getMergeCells() as $mergeRange) {
            [$startCell, $endCell] = Coordinate::splitRange($mergeRange)[0];
            [, $r1] = Coordinate::coordinateFromString($startCell);
            [, $r2] = Coordinate::coordinateFromString($endCell);
            $r1 = (int) $r1;
            $r2 = (int) $r2;

            if ($r1 === $headerRow && $r2 > $maxHeaderRow && ($r2 - $r1) <= 3) {
                $maxHeaderRow = $r2;
            }
        }

        $startRow = $maxHeaderRow + 1;

        // 2. Map columns by inspecting headerRow..maxHeaderRow
        $columnMapping = [
            'components' => [],
        ];
        $componentNames = [];
        $nameColIdx = null;
        $genderColIdx = null;
        $finalBoundaryColIdx = null;

        $colLabels = [];
        for ($c = 1; $c <= $maxColIndex; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $bottomText = $this->normalizeCellText($sheet, "{$colLetter}{$maxHeaderRow}");
            $topText = $this->normalizeCellText($sheet, "{$colLetter}{$headerRow}");
            $rawBottom = trim((string) $sheet->getCell("{$colLetter}{$maxHeaderRow}")->getValue());
            $rawTop = trim((string) $sheet->getCell("{$colLetter}{$headerRow}")->getValue());

            $effectiveText = $bottomText !== '' ? $bottomText : $topText;
            $rawLabel = $rawBottom !== '' ? $rawBottom : $rawTop;
            $colLabels[$c] = [
                'letter' => $colLetter,
                'norm' => $effectiveText,
                'top_norm' => $topText,
                'raw' => $rawLabel,
            ];

            if ($effectiveText === '') {
                continue;
            }

            if (! isset($columnMapping['no']) && $this->matchesExactOrPrefix($effectiveText, ['no', 'no.', 'nomor', 'no urut'])) {
                $columnMapping['no'] = $colLetter;
                continue;
            }

            if (! isset($columnMapping['student_code']) && $this->matchesAny($effectiveText, ['nisn', 'nis', 'no induk', 'nomor induk', 'nis/nisn', 'kode siswa', 'kode'])) {
                $columnMapping['student_code'] = $colLetter;
                continue;
            }

            if (! isset($columnMapping['student_name']) && $this->matchesAny($effectiveText, ['nama siswa', 'nama peserta didik', 'peserta didik', 'nama lengkap', 'nama murid', 'nama', 'murid'])) {
                $columnMapping['student_name'] = $colLetter;
                $nameColIdx = $c;
                continue;
            }

            if (! isset($columnMapping['gender']) && $this->matchesAny($effectiveText, ['l/p', 'jk', 'jenis kelamin', 'kelamin', 'l / p'])) {
                $columnMapping['gender'] = $colLetter;
                $genderColIdx = $c;
                continue;
            }

            if (! isset($columnMapping['raw_score']) && $this->matchesAny($effectiveText, ['nilai murni', 'murni', 'nilai asli'])) {
                $columnMapping['raw_score'] = $colLetter;
                if ($finalBoundaryColIdx === null) {
                    $finalBoundaryColIdx = $c;
                }
                continue;
            }

            if (! isset($columnMapping['remedial_score']) && $this->matchesAny($effectiveText, ['remedial', 'perbaikan', 'remidi', 'nilai remedial'])) {
                $columnMapping['remedial_score'] = $colLetter;
                if ($finalBoundaryColIdx === null) {
                    $finalBoundaryColIdx = $c;
                }
                continue;
            }

            if (! isset($columnMapping['final_score']) && $this->matchesAny($effectiveText, ['nilai akhir', 'na', 'nilai rapor', 'rapor', 'rata-rata', 'rerata', 'akhir', 'jumlah nilai'])) {
                $columnMapping['final_score'] = $colLetter;
                if ($finalBoundaryColIdx === null) {
                    $finalBoundaryColIdx = $c;
                }
                continue;
            }

            if (! isset($columnMapping['status']) && $this->matchesAny($effectiveText, ['status', 'ket', 'ket.', 'keterangan', 'tuntas', 'ketuntasan', 'kelulusan'])) {
                $columnMapping['status'] = $colLetter;
                if ($finalBoundaryColIdx === null) {
                    $finalBoundaryColIdx = $c;
                }
                continue;
            }

            if (! isset($columnMapping['description']) && $this->matchesAny($effectiveText, ['deskripsi', 'capaian', 'catatan', 'deskripsi rapor'])) {
                $columnMapping['description'] = $colLetter;
                if ($finalBoundaryColIdx === null) {
                    $finalBoundaryColIdx = $c;
                }
                continue;
            }
        }

        if (! isset($columnMapping['student_name'])) {
            $columnMapping['student_name'] = 'C';
            $nameColIdx = 3;
        }

        // 3. Detect component score columns between (gender || student_name) and finalBoundaryColIdx
        $compStartIdx = ($genderColIdx !== null ? $genderColIdx : $nameColIdx) + 1;
        $compEndIdx = $finalBoundaryColIdx !== null ? ($finalBoundaryColIdx - 1) : min($maxColIndex, $compStartIdx + 8);
        $alreadyMapped = array_values(array_filter($columnMapping, fn ($v) => is_string($v)));

        for ($c = $compStartIdx; $c <= $compEndIdx; $c++) {
            $info = $colLabels[$c] ?? null;
            if (! $info) {
                continue;
            }
            $colLetter = $info['letter'];
            if (in_array($colLetter, $alreadyMapped, true)) {
                continue;
            }

            $norm = $info['norm'];
            $topNorm = $info['top_norm'];
            $isComponentKeyword = $this->matchesAny($norm.' '.$topNorm, [
                'tugas', 'uh', 'ph', 'uts', 'pts', 'uas', 'pas', 'sumatif', 'formatif', 'kd', 'tp', 'nilai', 'harian', 'ujian', 'praktek', 'praktik', 'proyek',
            ]) || preg_match('/^[0-9]{1,2}$/', $norm) === 1;

            if ($isComponentKeyword || ($finalBoundaryColIdx !== null && $norm !== '')) {
                $columnMapping['components'][] = $colLetter;
                $cleanName = $info['raw'] !== '' ? $info['raw'] : 'Komponen '.(count($componentNames) + 1);
                $componentNames[] = mb_substr($cleanName, 0, 60);
            }
        }

        // 4. Detect sample_row_count by scanning down from startRow
        $nameCol = $columnMapping['student_name'];
        $noCol = $columnMapping['no'] ?? 'A';
        $sampleRowCount = 0;

        for ($r = $startRow; $r <= $highestRow; $r++) {
            $nameVal = trim((string) $sheet->getCell("{$nameCol}{$r}")->getValue());
            $noVal = trim((string) $sheet->getCell("{$noCol}{$r}")->getValue());
            $firstColsText = mb_strtolower($noVal.' '.$nameVal);

            // Stop if we hit summary or signature rows at the bottom
            if ($this->isFooterOrSummaryRow($firstColsText)) {
                break;
            }

            $isNumericNo = is_numeric($noVal) && (int) $noVal > 0;
            $hasStudentName = $nameVal !== '' && ! str_starts_with($nameVal, '=');

            if ($isNumericNo || $hasStudentName) {
                $sampleRowCount++;
            } else {
                // If we already found student rows and hit an empty row, stop
                if ($sampleRowCount > 0) {
                    break;
                }
            }
        }

        if ($sampleRowCount < 1) {
            $sampleRowCount = 1;
        }

        // 5. Detect header_mapping above headerRow
        $headerMapping = $this->detectHeaderMetadataCells($sheet, max(1, $headerRow - 1), $maxColIndex);

        // 6. Build human-friendly detected_summary
        $compList = $columnMapping['components'] !== []
            ? implode(', ', $columnMapping['components'])
            : 'otomatis';
        $finalColLabel = $columnMapping['final_score'] ?? '-';
        $detectedSummary = sprintf(
            'Terbaca otomatis: Data siswa mulai baris %d (%d baris contoh), Kolom Nama (%s), Kolom Nilai (%s), Nilai Akhir (%s).',
            $startRow,
            $sampleRowCount,
            $columnMapping['student_name'],
            $compList,
            $finalColLabel
        );

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return [
            'start_row' => $startRow,
            'sample_row_count' => $sampleRowCount,
            'header_mapping' => $headerMapping,
            'column_mapping' => $columnMapping,
            'component_names' => $componentNames,
            'detected_summary' => $detectedSummary,
        ];
    }

    private function normalizeCellText(Worksheet $sheet, string $coord): string
    {
        $raw = (string) $sheet->getCell($coord)->getValue();
        $clean = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $raw)));

        return trim($clean, " \t\n\r\0\x0B:.");
    }

    /**
     * @param  list<string>  $keywords
     */
    private function matchesAny(string $text, array $keywords): bool
    {
        if ($text === '') {
            return false;
        }

        foreach ($keywords as $kw) {
            if ($text === $kw || str_contains($text, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $keywords
     */
    private function matchesExactOrPrefix(string $text, array $keywords): bool
    {
        foreach ($keywords as $kw) {
            if ($text === $kw || str_starts_with($text, $kw.' ')) {
                return true;
            }
        }

        return false;
    }

    private function isFooterOrSummaryRow(string $lowerText): bool
    {
        $trimmed = trim($lowerText);
        if ($trimmed === '') {
            return false;
        }

        $stopWords = [
            'jumlah',
            'rata-rata',
            'rerata',
            'nilai tertinggi',
            'nilai terendah',
            'mengetahui',
            'kepala sekolah',
            'guru mata pelajaran',
            'wali kelas',
            'catatan:',
        ];

        foreach ($stopWords as $word) {
            if (str_contains($trimmed, $word)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Scan rows 1..$maxMetaRow for metadata labels (Kelas, Mata Pelajaran, Tahun Ajaran, KKM, dll.)
     * and map them to the value cell on their right.
     *
     * @return array<string, string>
     */
    private function detectHeaderMetadataCells(Worksheet $sheet, int $maxMetaRow, int $maxColIndex): array
    {
        $mapping = [];

        $patterns = [
            'classroom_name' => ['kelas / semester', 'kelas/semester', 'kelas', 'rombel'],
            'subject_name' => ['mata pelajaran', 'mapel', 'bidang studi'],
            'academic_year' => ['tahun pelajaran', 'tahun ajaran', 'thn ajaran', 'semester'],
            'kkm' => ['kkm', 'kktp', 'batas tuntas'],
            'school_name' => ['nama sekolah', 'satuan pendidikan', 'sekolah'],
            'teacher_name' => ['guru mata pelajaran', 'guru pengampu', 'nama guru'],
        ];

        for ($r = 1; $r <= $maxMetaRow; $r++) {
            for ($c = 1; $c <= min(10, $maxColIndex); $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $text = $this->normalizeCellText($sheet, "{$colLetter}{$r}");
                if ($text === '') {
                    continue;
                }

                foreach ($patterns as $key => $keywords) {
                    if (isset($mapping[$key])) {
                        continue;
                    }

                    foreach ($keywords as $kw) {
                        if ($text === $kw || str_starts_with($text, $kw)) {
                            $targetCol = $this->findValueColumnToRight($sheet, $r, $c, $maxColIndex);
                            if ($targetCol !== null) {
                                $mapping[$key] = "{$targetCol}{$r}";
                            }
                            break 2;
                        }
                    }
                }
            }
        }

        return $mapping;
    }

    private function findValueColumnToRight(Worksheet $sheet, int $row, int $labelColIdx, int $maxColIndex): ?string
    {
        for ($next = $labelColIdx + 1; $next <= min($labelColIdx + 4, $maxColIndex); $next++) {
            $colLetter = Coordinate::stringFromColumnIndex($next);
            $val = trim((string) $sheet->getCell("{$colLetter}{$row}")->getValue());

            // Skip cells that only contain ":" or are merged slave cells of the label
            if ($val === ':') {
                continue;
            }

            if ($val !== '') {
                return $colLetter;
            }
        }

        $fallbackCol = $labelColIdx + 1;
        if ($fallbackCol <= $maxColIndex) {
            $colLetter = Coordinate::stringFromColumnIndex($fallbackCol);
            if (trim((string) $sheet->getCell("{$colLetter}{$row}")->getValue()) === ':' && ($fallbackCol + 1) <= $maxColIndex) {
                return Coordinate::stringFromColumnIndex($fallbackCol + 1);
            }

            return $colLetter;
        }

        return null;
    }
}
