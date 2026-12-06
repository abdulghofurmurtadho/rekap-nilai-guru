<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\SchoolExcelTemplate;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SchoolTemplateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a realistic old gradebook .xlsx already containing 5 old students,
     * an =AVERAGE(E{row}:G{row}) formula in column H, and a Principal signature block at the bottom.
     */
    private function createFilledOldSampleXlsx(string $filename = 'rekap_lama_sekolah.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Leger');

        // Kop & Metadata Header
        $sheet->setCellValue('A1', 'DAFTAR NILAI RAPOR SEKOLAH');
        $sheet->setCellValue('B4', 'Nama Sekolah');
        $sheet->setCellValue('C4', 'SMP Lama Contoh');
        $sheet->setCellValue('B5', 'Kelas');
        $sheet->setCellValue('C5', 'VII-Lama');
        $sheet->setCellValue('B6', 'Mata Pelajaran');
        $sheet->setCellValue('C6', 'Mapel Lama');

        // Table Header at Row 11
        $sheet->setCellValue('A11', 'No');
        $sheet->setCellValue('B11', 'NIS');
        $sheet->setCellValue('C11', 'Nama Siswa');
        $sheet->setCellValue('D11', 'L/P');
        $sheet->setCellValue('E11', 'Tugas 1');
        $sheet->setCellValue('F11', 'UTS');
        $sheet->setCellValue('G11', 'UAS');
        $sheet->setCellValue('H11', 'Nilai Akhir');
        $sheet->setCellValue('I11', 'Keterangan');

        // 5 Old Sample Student Rows at Rows 12..16
        for ($i = 0; $i < 5; $i++) {
            $row = 12 + $i;
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", '9900'.($i + 1));
            $sheet->setCellValue("C{$row}", 'Siswa Lama Ke-'.($i + 1));
            $sheet->setCellValue("D{$row}", 'L');
            $sheet->setCellValue("E{$row}", 70);
            $sheet->setCellValue("F{$row}", 75);
            $sheet->setCellValue("G{$row}", 80);
            $sheet->setCellValue("H{$row}", "=AVERAGE(E{$row}:G{$row})");
            $sheet->setCellValue("I{$row}", 'TUNTAS');
        }

        // Signature Block at the bottom (Rows 18..20 when there are 5 sample rows 12..16)
        $sheet->setCellValue('B18', 'Mengetahui,');
        $sheet->setCellValue('B19', 'Kepala Sekolah');
        $sheet->setCellValue('B20', 'Drs. Kepala Sekolah Lama');

        $tempPath = tempnam(sys_get_temp_dir(), 'filled_tpl_').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return new UploadedFile(
            $tempPath,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_zero_config_auto_analyzes_old_filled_xlsx_and_dynamically_expands_for_8_students_and_shrinks_for_2_students(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->create([
            'name' => 'Ibu Guru Teladan, S.Pd.',
            'role' => 'teacher',
            'is_vip_lifetime' => true,
            'school_name' => 'SMP Negeri 1 Harapan',
        ]);

        // 1. Upload old filled sample file with ZERO manual coordinate input!
        $sampleFile = $this->createFilledOldSampleXlsx('format_rapor_ibu.xlsx');

        $uploadResponse = $this->actingAs($teacher)->post(route('school-templates.store'), [
            'template_file' => $sampleFile,
        ]);

        $uploadResponse->assertRedirect(route('school-templates.index'));
        $uploadResponse->assertSessionHasNoErrors();

        $template = SchoolExcelTemplate::where('user_id', $teacher->id)->firstOrFail();

        // Verify analyzer auto-detected start_row = 12, sample_row_count = 5, and columns A..I
        $this->assertSame(12, $template->start_row);
        $this->assertSame(5, $template->sample_row_count);
        $this->assertSame('A', $template->column_mapping['no']);
        $this->assertSame('B', $template->column_mapping['student_code']);
        $this->assertSame('C', $template->column_mapping['student_name']);
        $this->assertSame('D', $template->column_mapping['gender']);
        $this->assertSame(['E', 'F', 'G'], $template->column_mapping['components']);
        $this->assertSame('H', $template->column_mapping['final_score']);
        $this->assertSame('I', $template->column_mapping['status']);

        $year = AcademicYear::create([
            'user_id' => $teacher->id,
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $subject = Subject::create([
            'user_id' => $teacher->id,
            'name' => 'Bahasa Indonesia',
            'code' => 'BIND',
            'kkm' => 75.00,
            'rounding_mode' => 'decimal_2',
        ]);

        // =========================================================================
        // CASE A: Export a class with 8 new students (> 5 sample rows)
        // Expected: 3 new rows inserted, all 8 students filled at rows 12..19,
        // =AVERAGE(E{r}:G{r}) formula copied & shifted to row 19,
        // and Principal signature block pushed down by 3 rows from 18..20 to 21..23!
        // =========================================================================
        $class8 = Classroom::create([
            'user_id' => $teacher->id,
            'academic_year_id' => $year->id,
            'name' => 'Kelas VIII-A',
        ]);

        $comp1 = AssessmentComponent::create([
            'user_id' => $teacher->id,
            'class_id' => $class8->id,
            'subject_id' => $subject->id,
            'name' => 'Tugas 1',
            'weight_percentage' => 30,
            'sort_order' => 1,
        ]);
        $comp2 = AssessmentComponent::create([
            'user_id' => $teacher->id,
            'class_id' => $class8->id,
            'subject_id' => $subject->id,
            'name' => 'UTS',
            'weight_percentage' => 30,
            'sort_order' => 2,
        ]);
        $comp3 = AssessmentComponent::create([
            'user_id' => $teacher->id,
            'class_id' => $class8->id,
            'subject_id' => $subject->id,
            'name' => 'UAS',
            'weight_percentage' => 40,
            'sort_order' => 3,
        ]);

        for ($i = 1; $i <= 8; $i++) {
            $student = Student::create([
                'user_id' => $teacher->id,
                'class_id' => $class8->id,
                'student_code' => sprintf('0080%d', $i),
                'full_name' => sprintf('Murid Baru %02d', $i),
                'gender' => $i % 2 === 0 ? 'P' : 'L',
                'status' => 'active',
            ]);

            StudentScore::create([
                'user_id' => $teacher->id,
                'student_id' => $student->id,
                'component_id' => $comp1->id,
                'score' => 80 + $i,
                'updated_by' => $teacher->id,
            ]);
            StudentScore::create([
                'user_id' => $teacher->id,
                'student_id' => $student->id,
                'component_id' => $comp2->id,
                'score' => 85,
                'updated_by' => $teacher->id,
            ]);
            StudentScore::create([
                'user_id' => $teacher->id,
                'student_id' => $student->id,
                'component_id' => $comp3->id,
                'score' => 90,
                'updated_by' => $teacher->id,
            ]);
        }

        $export8 = $this->actingAs($teacher)->get(route('school-templates.export', [
            'template_id' => $template->id,
            'class_id' => $class8->id,
            'subject_id' => $subject->id,
        ]));

        $export8->assertOk();

        $out8Path = tempnam(sys_get_temp_dir(), 'out8_').'.xlsx';
        file_put_contents($out8Path, $export8->getContent());
        $wb8 = IOFactory::load($out8Path);
        $sheet8 = $wb8->getSheet(0);

        // Verify all 8 students at rows 12..19 and shifted formulas
        for ($i = 1; $i <= 8; $i++) {
            $r = 11 + $i;
            $this->assertEquals($i, $sheet8->getCell("A{$r}")->getValue());
            $this->assertSame(sprintf('0080%d', $i), $sheet8->getCell("B{$r}")->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet8->getCell("B{$r}")->getDataType());
            $this->assertSame(sprintf('Murid Baru %02d', $i), $sheet8->getCell("C{$r}")->getValue());
            $this->assertSame("=AVERAGE(E{$r}:G{$r})", $sheet8->getCell("H{$r}")->getValue());
        }

        // Verify Principal signature block shifted down by +3 rows (from 18..20 to 21..23) without being overwritten!
        $this->assertSame('Mengetahui,', $sheet8->getCell('B21')->getValue());
        $this->assertSame('Kepala Sekolah', $sheet8->getCell('B22')->getValue());
        $this->assertSame('Drs. Kepala Sekolah Lama', $sheet8->getCell('B23')->getValue());

        $wb8->disconnectWorksheets();
        @unlink($out8Path);

        // =========================================================================
        // CASE B: Export a class with 2 new students (< 5 sample rows)
        // Expected: 3 excess sample rows removed, 2 students at rows 12..13,
        // no leftover old students, and Principal signature block pulled up by 3 rows to 15..17!
        // =========================================================================
        $class2 = Classroom::create([
            'user_id' => $teacher->id,
            'academic_year_id' => $year->id,
            'name' => 'Kelas VIII-B',
        ]);

        $c2Comp1 = AssessmentComponent::create([
            'user_id' => $teacher->id,
            'class_id' => $class2->id,
            'subject_id' => $subject->id,
            'name' => 'Tugas',
            'weight_percentage' => 100,
            'sort_order' => 1,
        ]);

        for ($i = 1; $i <= 2; $i++) {
            $st = Student::create([
                'user_id' => $teacher->id,
                'class_id' => $class2->id,
                'student_code' => sprintf('0020%d', $i),
                'full_name' => sprintf('Siswa Kelas Kecil %d', $i),
                'gender' => 'P',
                'status' => 'active',
            ]);

            StudentScore::create([
                'user_id' => $teacher->id,
                'student_id' => $st->id,
                'component_id' => $c2Comp1->id,
                'score' => 92,
                'updated_by' => $teacher->id,
            ]);
        }

        $export2 = $this->actingAs($teacher)->get(route('school-templates.export', [
            'template_id' => $template->id,
            'class_id' => $class2->id,
            'subject_id' => $subject->id,
        ]));

        $export2->assertOk();

        $out2Path = tempnam(sys_get_temp_dir(), 'out2_').'.xlsx';
        file_put_contents($out2Path, $export2->getContent());
        $wb2 = IOFactory::load($out2Path);
        $sheet2 = $wb2->getSheet(0);

        $this->assertSame('Siswa Kelas Kecil 1', $sheet2->getCell('C12')->getValue());
        $this->assertSame('=AVERAGE(E12:G12)', $sheet2->getCell('H12')->getValue());
        $this->assertSame('Siswa Kelas Kecil 2', $sheet2->getCell('C13')->getValue());
        $this->assertSame('=AVERAGE(E13:G13)', $sheet2->getCell('H13')->getValue());

        // Row 14 is now the single spacer row before the signature block at rows 15..17
        $this->assertNull($sheet2->getCell('C14')->getValue());
        $this->assertSame('Mengetahui,', $sheet2->getCell('B15')->getValue());
        $this->assertSame('Kepala Sekolah', $sheet2->getCell('B16')->getValue());
        $this->assertSame('Drs. Kepala Sekolah Lama', $sheet2->getCell('B17')->getValue());

        $wb2->disconnectWorksheets();
        @unlink($out2Path);
    }

    public function test_upload_rejects_invalid_file_and_invalid_cell_coordinates(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_vip_lifetime' => true,
        ]);

        // 1. Disguised non-xlsx text file
        $fakeFile = UploadedFile::fake()->createWithContent(
            'palsu.xlsx',
            'Bukan file zip/xlsx yang valid'
        );

        $badFileResponse = $this->actingAs($teacher)->post(route('school-templates.store'), [
            'name' => 'Template Rusak',
            'template_file' => $fakeFile,
        ]);

        $badFileResponse->assertSessionHasErrors('template_file');

        // 2. Invalid coordinates & invalid column letters in advanced settings
        $validFile = $this->createFilledOldSampleXlsx();

        $badMappingResponse = $this->actingAs($teacher)->post(route('school-templates.store'), [
            'name' => 'Template Koordinat Salah',
            'template_file' => $validFile,
            'start_row' => 12,
            'header_mapping' => [
                'school_name' => 'INVALID_99999',
            ],
            'column_mapping' => [
                'student_name' => 'C12',
                'components' => 'E, 123',
            ],
        ]);

        $badMappingResponse->assertSessionHasErrors([
            'header_mapping.school_name',
            'column_mapping.student_name',
            'column_mapping.components.1',
        ]);
    }

    public function test_anti_idor_prevents_teacher_from_accessing_another_teachers_template(): void
    {
        Storage::fake('local');

        $teacherA = User::factory()->create(['role' => 'teacher', 'is_vip_lifetime' => true]);
        $teacherB = User::factory()->create(['role' => 'teacher', 'is_vip_lifetime' => true]);

        $file = $this->createFilledOldSampleXlsx();
        $this->actingAs($teacherA)->post(route('school-templates.store'), [
            'name' => 'Template Milik Guru A',
            'template_file' => $file,
        ]);

        $templateA = SchoolExcelTemplate::where('user_id', $teacherA->id)->firstOrFail();

        $yearB = AcademicYear::create([
            'user_id' => $teacherB->id,
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $classB = Classroom::create([
            'user_id' => $teacherB->id,
            'academic_year_id' => $yearB->id,
            'name' => '7-B',
        ]);
        $subjectB = Subject::create([
            'user_id' => $teacherB->id,
            'name' => 'IPA',
            'kkm' => 75,
            'rounding_mode' => 'decimal_2',
        ]);

        $this->actingAs($teacherB)
            ->put(route('school-templates.update', $templateA->id), [
                'name' => 'Hack',
                'start_row' => 12,
                'column_mapping' => ['student_name' => 'C'],
            ])
            ->assertNotFound();

        $this->actingAs($teacherB)
            ->get(route('school-templates.download', $templateA->id))
            ->assertNotFound();

        $this->actingAs($teacherB)
            ->get(route('school-templates.export', [
                'template_id' => $templateA->id,
                'class_id' => $classB->id,
                'subject_id' => $subjectB->id,
            ]))
            ->assertNotFound();

        $this->actingAs($teacherB)
            ->delete(route('school-templates.destroy', $templateA->id))
            ->assertNotFound();

        Storage::disk('local')->assertExists($templateA->file_path);
    }

    public function test_formula_injection_is_neutralized_and_deleting_template_removes_physical_file(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->create(['role' => 'teacher', 'is_vip_lifetime' => true]);
        $file = $this->createFilledOldSampleXlsx();

        $this->actingAs($teacher)->post(route('school-templates.store'), [
            'template_file' => $file,
        ]);

        $template = SchoolExcelTemplate::where('user_id', $teacher->id)->firstOrFail();
        $filePath = $template->file_path;

        $year = AcademicYear::create([
            'user_id' => $teacher->id,
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $classroom = Classroom::create([
            'user_id' => $teacher->id,
            'academic_year_id' => $year->id,
            'name' => 'Kelas 7-A',
        ]);
        $subject = Subject::create([
            'user_id' => $teacher->id,
            'name' => 'Matematika',
            'kkm' => 75.00,
            'rounding_mode' => 'decimal_2',
        ]);

        Student::create([
            'user_id' => $teacher->id,
            'class_id' => $classroom->id,
            'student_code' => '00123',
            'full_name' => '=CMD|\' /C calc\'!A0',
            'gender' => 'L',
            'status' => 'active',
        ]);

        $exportResponse = $this->actingAs($teacher)->get(route('school-templates.export', [
            'template_id' => $template->id,
            'class_id' => $classroom->id,
            'subject_id' => $subject->id,
        ]));

        $exportResponse->assertOk();

        $tempOut = tempnam(sys_get_temp_dir(), 'inj_').'.xlsx';
        file_put_contents($tempOut, $exportResponse->getContent());
        $spreadsheet = IOFactory::load($tempOut);
        $sheet = $spreadsheet->getSheet(0);

        $this->assertSame('=CMD|\' /C calc\'!A0', $sheet->getCell('C12')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C12')->getDataType());

        $spreadsheet->disconnectWorksheets();
        @unlink($tempOut);

        // Delete template and verify physical file removal
        $this->actingAs($teacher)
            ->delete(route('school-templates.destroy', $template->id))
            ->assertRedirect(route('school-templates.index'));

        $this->assertDatabaseMissing('school_excel_templates', ['id' => $template->id]);
        Storage::disk('local')->assertMissing($filePath);
    }
}
