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

    private function createSampleXlsxUploadedFile(string $filename = 'template_sekolah.xlsx', string $sheetTitle = 'Leger'): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetTitle);

        // Pre-populate school template header & built-in formula in unmapped column J
        $sheet->setCellValue('A1', 'FORMAT RESMI LEGER SEKOLAH');
        $sheet->setCellValue('J12', '=SUM(E12:G12)');

        $tempPath = tempnam(sys_get_temp_dir(), 'tpl_').'.xlsx';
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

    public function test_teacher_can_upload_valid_xlsx_template_and_save_mappings(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->create(['role' => 'teacher']);
        $file = $this->createSampleXlsxUploadedFile('format_smpn1.xlsx', 'Leger');

        $response = $this->actingAs($teacher)->post(route('school-templates.store'), [
            'name' => 'Format Leger SMPN 1',
            'template_file' => $file,
            'sheet_name' => 'Leger',
            'start_row' => 12,
            'header_mapping' => [
                'school_name' => 'C3',
                'classroom_name' => 'C4',
                'subject_name' => 'C5',
            ],
            'column_mapping' => [
                'no' => 'A',
                'student_code' => 'B',
                'student_name' => 'C',
                'gender' => 'D',
                'components' => 'E, F, G',
                'final_score' => 'H',
                'status' => 'I',
            ],
        ]);

        $response->assertRedirect(route('school-templates.index'));
        $response->assertSessionHasNoErrors();

        $template = SchoolExcelTemplate::where('user_id', $teacher->id)->firstOrFail();
        $this->assertSame('Format Leger SMPN 1', $template->name);
        $this->assertSame(12, $template->start_row);
        $this->assertSame(['E', 'F', 'G'], $template->column_mapping['components']);
        $this->assertSame('C3', $template->header_mapping['school_name']);

        Storage::disk('local')->assertExists($template->file_path);
    }

    public function test_upload_rejects_invalid_file_and_invalid_cell_coordinates(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->create(['role' => 'teacher']);

        // 1. Disguised non-xlsx text file
        $fakeFile = UploadedFile::fake()->createWithContent(
            'palsu.xlsx',
            'Bukan file zip/xlsx yang valid'
        );

        $badFileResponse = $this->actingAs($teacher)->post(route('school-templates.store'), [
            'name' => 'Template Rusak',
            'template_file' => $fakeFile,
            'start_row' => 10,
            'column_mapping' => [
                'student_name' => 'C',
            ],
        ]);

        $badFileResponse->assertSessionHasErrors('template_file');

        // 2. Invalid coordinates & invalid column letters
        $validFile = $this->createSampleXlsxUploadedFile();

        $badMappingResponse = $this->actingAs($teacher)->post(route('school-templates.store'), [
            'name' => 'Template Koordinat Salah',
            'template_file' => $validFile,
            'start_row' => 12,
            'header_mapping' => [
                'school_name' => 'INVALID_99999',
            ],
            'column_mapping' => [
                'student_name' => 'C12', // should only be column letters A-Z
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

        $teacherA = User::factory()->create(['role' => 'teacher']);
        $teacherB = User::factory()->create(['role' => 'teacher']);

        $file = $this->createSampleXlsxUploadedFile();
        $this->actingAs($teacherA)->post(route('school-templates.store'), [
            'name' => 'Template Milik Guru A',
            'template_file' => $file,
            'start_row' => 12,
            'column_mapping' => ['student_name' => 'C'],
        ]);

        $templateA = SchoolExcelTemplate::where('user_id', $teacherA->id)->firstOrFail();

        // Teacher B setup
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

        // Teacher B tries to update, download, export, or delete Teacher A's template -> 404 Not Found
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

    public function test_export_fills_template_cells_accurately_preserves_leading_zero_nis_and_neutralizes_formula_injection(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->create([
            'name' => 'Budi Santoso, S.Pd.',
            'role' => 'teacher',
            'school_name' => 'SMP Negeri 1 Nusantara',
            'nip_nuptk' => '198504122010011005',
        ]);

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
            'code' => 'MTK',
            'kkm' => 75.00,
            'rounding_mode' => 'decimal_2',
        ]);

        $comp1 = AssessmentComponent::create([
            'user_id' => $teacher->id,
            'class_id' => $classroom->id,
            'subject_id' => $subject->id,
            'name' => 'Tugas',
            'weight_percentage' => 40,
            'sort_order' => 1,
        ]);

        $comp2 = AssessmentComponent::create([
            'user_id' => $teacher->id,
            'class_id' => $classroom->id,
            'subject_id' => $subject->id,
            'name' => 'UAS',
            'weight_percentage' => 60,
            'sort_order' => 2,
        ]);

        // Student with leading zero NIS and formula-injection-like name
        $student = Student::create([
            'user_id' => $teacher->id,
            'class_id' => $classroom->id,
            'student_code' => '00123',
            'full_name' => '=CMD|\' /C calc\'!A0',
            'gender' => 'L',
            'status' => 'active',
        ]);

        StudentScore::create([
            'user_id' => $teacher->id,
            'student_id' => $student->id,
            'component_id' => $comp1->id,
            'score' => 80,
            'updated_by' => $teacher->id,
        ]);

        StudentScore::create([
            'user_id' => $teacher->id,
            'student_id' => $student->id,
            'component_id' => $comp2->id,
            'score' => 90,
            'updated_by' => $teacher->id,
        ]);

        $file = $this->createSampleXlsxUploadedFile('template_resmi.xlsx', 'Leger');

        $this->actingAs($teacher)->post(route('school-templates.store'), [
            'name' => 'Template Resmi Sekolah',
            'template_file' => $file,
            'sheet_name' => 'Leger',
            'start_row' => 12,
            'header_mapping' => [
                'school_name' => 'C3',
                'classroom_name' => 'C4',
                'subject_name' => 'C5',
                'kkm' => 'C6',
                'teacher_name' => 'C7',
            ],
            'column_mapping' => [
                'no' => 'A',
                'student_code' => 'B',
                'student_name' => 'C',
                'gender' => 'D',
                'components' => ['E', 'F'],
                'final_score' => 'H',
                'status' => 'I',
            ],
        ]);

        $template = SchoolExcelTemplate::where('user_id', $teacher->id)->firstOrFail();

        $exportResponse = $this->actingAs($teacher)->get(route('school-templates.export', [
            'template_id' => $template->id,
            'class_id' => $classroom->id,
            'subject_id' => $subject->id,
        ]));

        $exportResponse->assertOk();
        $exportResponse->assertHeader(
            'Content-Type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        $tempOut = tempnam(sys_get_temp_dir(), 'out_').'.xlsx';
        file_put_contents($tempOut, $exportResponse->getContent());

        $spreadsheet = IOFactory::load($tempOut);
        $sheet = $spreadsheet->getSheetByName('Leger');
        $this->assertNotNull($sheet);

        // Verify original template header A1 and built-in formula in unmapped J12 remain intact
        $this->assertSame('FORMAT RESMI LEGER SEKOLAH', $sheet->getCell('A1')->getValue());
        $this->assertSame('=SUM(E12:G12)', $sheet->getCell('J12')->getValue());

        // Verify mapped header cells
        $this->assertSame('SMP Negeri 1 Nusantara', $sheet->getCell('C3')->getValue());
        $this->assertSame('Kelas 7-A', $sheet->getCell('C4')->getValue());
        $this->assertSame('Matematika', $sheet->getCell('C5')->getValue());
        $this->assertEquals(75.0, $sheet->getCell('C6')->getValue());
        $this->assertSame('Budi Santoso, S.Pd.', $sheet->getCell('C7')->getValue());

        // Verify student row at row 12
        $this->assertEquals(1, $sheet->getCell('A12')->getValue());
        $this->assertSame('00123', $sheet->getCell('B12')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B12')->getDataType());

        // Verify formula injection string in student_name is stored as explicit TYPE_STRING, NOT TYPE_FORMULA
        $this->assertSame('=CMD|\' /C calc\'!A0', $sheet->getCell('C12')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C12')->getDataType());

        $this->assertSame('L', $sheet->getCell('D12')->getValue());
        $this->assertEquals(80.0, $sheet->getCell('E12')->getValue());
        $this->assertEquals(90.0, $sheet->getCell('F12')->getValue());
        $this->assertEquals(86.0, $sheet->getCell('H12')->getValue()); // 80*0.4 + 90*0.6 = 86
        $this->assertSame('TUNTAS', $sheet->getCell('I12')->getValue());

        $spreadsheet->disconnectWorksheets();
        @unlink($tempOut);
    }

    public function test_deleting_template_removes_physical_xlsx_file_from_storage(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->create(['role' => 'teacher']);
        $file = $this->createSampleXlsxUploadedFile();

        $this->actingAs($teacher)->post(route('school-templates.store'), [
            'name' => 'Template Akan Dihapus',
            'template_file' => $file,
            'start_row' => 12,
            'column_mapping' => ['student_name' => 'C'],
        ]);

        $template = SchoolExcelTemplate::where('user_id', $teacher->id)->firstOrFail();
        $filePath = $template->file_path;

        Storage::disk('local')->assertExists($filePath);

        $deleteResponse = $this->actingAs($teacher)->delete(route('school-templates.destroy', $template->id));
        $deleteResponse->assertRedirect(route('school-templates.index'));

        $this->assertDatabaseMissing('school_excel_templates', ['id' => $template->id]);
        Storage::disk('local')->assertMissing($filePath);
    }
}
