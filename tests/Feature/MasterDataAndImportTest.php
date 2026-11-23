<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MasterDataAndImportTest extends TestCase
{
    use RefreshDatabase;

    private function demoTeacher(): User
    {
        $this->seed(DatabaseSeeder::class);

        return User::where('email', 'guru@sekolah.sch.id')->firstOrFail();
    }

    public function test_academic_year_crud_and_activate(): void
    {
        $teacher = $this->demoTeacher();

        $this->actingAs($teacher)->get('/academic-years')->assertOk();

        $this->actingAs($teacher)->post('/academic-years', [
            'year_label' => '2026/2027',
            'semester' => 'Genap',
            'is_active' => false,
        ])->assertRedirect('/academic-years');

        $genap = AcademicYear::ownedBy($teacher->id)->where('semester', 'Genap')->firstOrFail();
        $this->assertFalse($genap->is_active);

        $this->actingAs($teacher)->post("/academic-years/{$genap->id}/activate")
            ->assertRedirect('/academic-years');

        $this->assertTrue($genap->fresh()->is_active);
        $this->assertSame(1, AcademicYear::ownedBy($teacher->id)->where('is_active', true)->count());

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $teacher->id,
            'action' => 'ACTIVATE_ACADEMIC_YEAR',
            'entity_id' => $genap->id,
        ]);
    }

    public function test_classroom_subject_and_student_crud_with_auto_student_code(): void
    {
        $teacher = $this->demoTeacher();
        $activeYear = AcademicYear::ownedBy($teacher->id)->where('is_active', true)->firstOrFail();

        // Kelas CRUD
        $this->actingAs($teacher)->get('/classes')->assertOk();
        $this->actingAs($teacher)->post('/classes', [
            'name' => 'Kelas 7-B',
            'academic_year_id' => $activeYear->id,
        ])->assertRedirect('/classes');

        $class7B = Classroom::ownedBy($teacher->id)->where('name', 'Kelas 7-B')->firstOrFail();

        // Mapel CRUD (KKM + rounding_mode)
        $this->actingAs($teacher)->get('/subjects')->assertOk();
        $this->actingAs($teacher)->post('/subjects', [
            'name' => 'Bahasa Indonesia',
            'code' => 'BIN',
            'kkm' => 78.5,
            'rounding_mode' => 'nearest_int',
        ])->assertRedirect('/subjects');

        $this->assertDatabaseHas('subjects', [
            'user_id' => $teacher->id,
            'name' => 'Bahasa Indonesia',
            'code' => 'BIN',
            'rounding_mode' => 'nearest_int',
        ]);

        // Siswa CRUD dengan student_code kosong -> auto-generate SW-0001 & SW-0002
        $this->actingAs($teacher)->get('/students')->assertOk();
        $this->actingAs($teacher)->post('/students', [
            'class_id' => $class7B->id,
            'student_code' => '',
            'full_name' => 'Siswa Tanpa NIS 1',
            'gender' => 'L',
            'status' => 'active',
        ])->assertRedirect("/students?class_id={$class7B->id}");

        $this->actingAs($teacher)->post('/students', [
            'class_id' => $class7B->id,
            'student_code' => null,
            'full_name' => 'Siswa Tanpa NIS 2',
            'gender' => 'P',
            'status' => 'active',
        ])->assertRedirect("/students?class_id={$class7B->id}");

        $this->assertDatabaseHas('students', [
            'user_id' => $teacher->id,
            'student_code' => 'SW-0001',
            'full_name' => 'Siswa Tanpa NIS 1',
        ]);
        $this->assertDatabaseHas('students', [
            'user_id' => $teacher->id,
            'student_code' => 'SW-0002',
            'full_name' => 'Siswa Tanpa NIS 2',
        ]);
    }

    public function test_soft_delete_and_restore_from_trash_for_class_subject_and_student(): void
    {
        $teacher = $this->demoTeacher();
        $class = Classroom::ownedBy($teacher->id)->firstOrFail();
        $subject = Subject::ownedBy($teacher->id)->firstOrFail();
        $student = Student::ownedBy($teacher->id)->firstOrFail();

        $this->actingAs($teacher)->delete("/students/{$student->id}")->assertRedirect();
        $this->actingAs($teacher)->delete("/subjects/{$subject->id}")->assertRedirect();
        $this->actingAs($teacher)->delete("/classes/{$class->id}")->assertRedirect();

        $this->assertSoftDeleted('students', ['id' => $student->id]);
        $this->assertSoftDeleted('subjects', ['id' => $subject->id]);
        $this->assertSoftDeleted('classes', ['id' => $class->id]);

        $this->actingAs($teacher)->get('/trash')
            ->assertOk()
            ->assertSee($student->full_name)
            ->assertSee($subject->name)
            ->assertSee($class->name);

        $this->actingAs($teacher)->post("/trash/class/{$class->id}/restore")->assertRedirect('/trash');
        $this->actingAs($teacher)->post("/trash/subject/{$subject->id}/restore")->assertRedirect('/trash');
        $this->actingAs($teacher)->post("/trash/student/{$student->id}/restore")->assertRedirect('/trash');

        $this->assertDatabaseHas('classes', ['id' => $class->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('subjects', ['id' => $subject->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('students', ['id' => $student->id, 'deleted_at' => null]);

        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'RESTORE_STUDENT')->exists());
    }

    public function test_multi_tenant_isolation_blocks_access_to_other_teacher_data(): void
    {
        $teacherA = $this->demoTeacher();
        $studentA = Student::ownedBy($teacherA->id)->firstOrFail();
        $classA = Classroom::ownedBy($teacherA->id)->firstOrFail();

        $teacherB = User::factory()->create();

        $this->actingAs($teacherB)->delete("/students/{$studentA->id}")->assertNotFound();
        $this->actingAs($teacherB)->put("/classes/{$classA->id}", [
            'name' => 'Hacked',
            'academic_year_id' => $classA->academic_year_id,
        ])->assertNotFound();
    }

    public function test_student_import_template_preview_validation_and_confirm_preserves_leading_zeros(): void
    {
        $teacher = $this->demoTeacher();
        $class = Classroom::ownedBy($teacher->id)->firstOrFail();

        // 1. Download template XLSX
        $this->actingAs($teacher)->get('/students/import/template')
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="template_import_siswa.xlsx"');

        // 2. Uji import CSV dengan leading zero (00123), nama kosong, kode duplikat, dan kode kosong (otomatis)
        $csvContent = implode("\n", [
            'student_code,full_name,gender,status',
            '00123,Bambang Leading Zero,L,active',
            '00101,Duplikat Dari Seeder,P,active',
            '00124,,L,active',
            ',Siswa Auto Kode,P,active',
        ]);

        $csvFile = UploadedFile::fake()->createWithContent('siswa.csv', $csvContent);

        $this->actingAs($teacher)->post('/students/import/preview', [
            'class_id' => $class->id,
            'file' => $csvFile,
        ])->assertRedirect('/students/import');

        $this->actingAs($teacher)->get('/students/import')
            ->assertOk()
            ->assertSee('00123')
            ->assertSee('Bambang Leading Zero')
            ->assertSee('sudah terdaftar di database')
            ->assertSee('Nama lengkap siswa kosong');

        $this->actingAs($teacher)->post('/students/import/confirm')
            ->assertRedirect("/students?class_id={$class->id}");

        $imported = Student::ownedBy($teacher->id)->where('full_name', 'Bambang Leading Zero')->firstOrFail();
        $this->assertSame('00123', $imported->student_code);

        $autoCoded = Student::ownedBy($teacher->id)->where('full_name', 'Siswa Auto Kode')->firstOrFail();
        $this->assertSame('SW-0001', $autoCoded->student_code);

        // Baris error tidak boleh masuk database
        $this->assertDatabaseMissing('students', ['full_name' => 'Duplikat Dari Seeder']);
        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'IMPORT_STUDENTS')->exists());

        // 3. Uji juga file XLSX sungguhan dengan leading zero 00999
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'student_code');
        $sheet->setCellValue('B1', 'full_name');
        $sheet->setCellValue('C1', 'gender');
        $sheet->setCellValue('D1', 'status');
        $sheet->setCellValueExplicit('A2', '00999', DataType::TYPE_STRING);
        $sheet->setCellValue('B2', 'Siswa Excel Asli');
        $sheet->setCellValue('C2', 'P');
        $sheet->setCellValue('D2', 'active');

        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_test_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        $xlsxFile = new UploadedFile($tmpPath, 'siswa_asli.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($teacher)->post('/students/import/preview', [
            'class_id' => $class->id,
            'file' => $xlsxFile,
        ])->assertRedirect('/students/import');

        $this->actingAs($teacher)->post('/students/import/confirm')
            ->assertRedirect("/students?class_id={$class->id}");

        $xlsxStudent = Student::ownedBy($teacher->id)->where('full_name', 'Siswa Excel Asli')->firstOrFail();
        $this->assertSame('00999', $xlsxStudent->student_code);

        @unlink($tmpPath);
    }
}
