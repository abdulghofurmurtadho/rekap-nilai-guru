<?php

namespace Tests\Feature;

use App\Models\AssessmentComponent;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportsBackupAuditTest extends TestCase
{
    use RefreshDatabase;

    private function demoTeacherWithSampleScores(): array
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::where('email', 'guru@sekolah.sch.id')->firstOrFail();
        $class = Classroom::ownedBy($teacher->id)->firstOrFail();
        $subject = Subject::ownedBy($teacher->id)->firstOrFail();
        $components = AssessmentComponent::ownedBy($teacher->id)
            ->where('class_id', $class->id)
            ->where('subject_id', $subject->id)
            ->orderBy('sort_order')
            ->get();
        $students = Student::ownedBy($teacher->id)
            ->where('class_id', $class->id)
            ->orderBy('full_name')
            ->get();

        // Simpan nilai untuk 2 siswa pertama
        $this->actingAs($teacher)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [
                $students[0]->id => [
                    $components[0]->id => 85,
                    $components[1]->id => 80,
                    $components[2]->id => 90,
                ],
                $students[1]->id => [
                    $components[0]->id => 60,
                    $components[1]->id => 65,
                    $components[2]->id => 60,
                ],
            ],
        ])->assertOk();

        return [$teacher, $class, $subject, $students];
    }

    public function test_export_excel_csv_and_print_view_work_and_record_audit_logs(): void
    {
        [$teacher, $class, $subject] = $this->demoTeacherWithSampleScores();

        // Halaman laporan
        $this->actingAs($teacher)->get('/reports')
            ->assertOk()
            ->assertSee($class->name)
            ->assertSee($subject->name);

        // Export Excel (.xlsx)
        $xlsxResponse = $this->actingAs($teacher)
            ->get("/reports/export/excel?class_id={$class->id}&subject_id={$subject->id}");

        $xlsxResponse->assertOk();
        $tmpFile = tempnam(sys_get_temp_dir(), 'rekap_xlsx_').'.xlsx';
        file_put_contents($tmpFile, $xlsxResponse->getContent());

        $spreadsheet = IOFactory::load($tmpFile);
        $sheet = $spreadsheet->getActiveSheet();
        $this->assertSame('REKAP NILAI SISWA', (string) $sheet->getCell('A1')->getValue());
        $this->assertSame('SMP NEGERI 1 NUSANTARA', (string) $sheet->getCell('A2')->getValue());
        $this->assertSame('00101', (string) $sheet->getCell('B10')->getValue());
        @unlink($tmpFile);

        // Export CSV (.csv)
        $csvResponse = $this->actingAs($teacher)
            ->get("/reports/export/csv?class_id={$class->id}&subject_id={$subject->id}");
        $csvResponse->assertOk();
        $csvContent = $csvResponse->getContent();
        $this->assertStringContainsString('SMP Negeri 1 Nusantara', $csvContent);
        $this->assertStringContainsString('00101', $csvContent);
        $this->assertStringContainsString('TUNTAS', $csvContent);
        $this->assertStringContainsString('REMEDIAL', $csvContent);

        // Print View A4 & F4 dengan kop dan blok tanda tangan
        $this->actingAs($teacher)
            ->get("/reports/print?class_id={$class->id}&subject_id={$subject->id}&paper=A4")
            ->assertOk()
            ->assertSee('@media print', false)
            ->assertSee('SMP Negeri 1 Nusantara')
            ->assertSee('Drs. Hendra Wijaya, M.Pd.')
            ->assertSee('197208171998021002')
            ->assertSee('Budi Santoso, S.Pd.')
            ->assertSee('198504122010011005');

        $this->actingAs($teacher)
            ->get("/reports/print?class_id={$class->id}&subject_id={$subject->id}&paper=F4")
            ->assertOk()
            ->assertSee('215mm 330mm', false);

        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'EXPORT_EXCEL')->exists());
        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'EXPORT_CSV')->exists());
        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'PRINT_REPORT')->exists());
    }

    public function test_backup_download_and_restore_with_auto_safety_checkpoint_and_isolation(): void
    {
        Storage::fake('local');

        [$teacher, $class, $subject, $students] = $this->demoTeacherWithSampleScores();

        // Buat guru lain untuk memastikan restore teacher A tidak menyentuh data teacher B
        $otherTeacher = User::factory()->create(['name' => 'Guru Lain']);
        $otherYear = $otherTeacher->academicYears()->create([
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        // 1. Unduh backup JSON
        $backupResponse = $this->actingAs($teacher)->get('/backups/download');
        $backupResponse->assertOk();
        $backupJson = $backupResponse->getContent();
        $decoded = json_decode($backupJson, true);

        $this->assertSame('1.0.0', $decoded['schema_version']);
        $this->assertArrayHasKey('exported_at', $decoded);
        $this->assertCount(5, $decoded['data']['students']);

        // 2. Ubah data sementara (hapus 1 siswa) lalu restore dari backup
        $students[0]->delete();
        $this->assertSame(4, Student::ownedBy($teacher->id)->count());

        // Restore tanpa checkbox konfirmasi harus gagal
        $badFile = UploadedFile::fake()->createWithContent('backup.json', $backupJson);
        $this->actingAs($teacher)->post('/backups/restore', [
            'backup_file' => $badFile,
        ])->assertSessionHasErrors('confirm_restore');

        // Restore file JSON rusak harus gagal
        $corruptFile = UploadedFile::fake()->createWithContent('corrupt.json', '{not-valid-json');
        $this->actingAs($teacher)->post('/backups/restore', [
            'backup_file' => $corruptFile,
            'confirm_restore' => '1',
        ])->assertSessionHasErrors('backup_file');

        // Restore valid dengan konfirmasi tegas
        $validFile = UploadedFile::fake()->createWithContent('backup.json', $backupJson);
        $this->actingAs($teacher)->post('/backups/restore', [
            'backup_file' => $validFile,
            'confirm_restore' => '1',
        ])->assertRedirect('/backups')->assertSessionHas('status');

        // Semua 5 siswa kembali aktif & auto-safety checkpoint tercipta
        $this->assertSame(5, Student::ownedBy($teacher->id)->count());
        $safetyFiles = Storage::disk('local')->files("safety_backups/user_{$teacher->id}");
        $this->assertCount(1, $safetyFiles);

        // Data guru lain tetap utuh
        $this->assertDatabaseHas('academic_years', ['id' => $otherYear->id, 'user_id' => $otherTeacher->id]);

        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'BACKUP_DATA')->exists());
        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'RESTORE_BACKUP')->exists());
    }

    public function test_audit_log_page_displays_filtered_logs_with_multi_tenant_isolation(): void
    {
        [$teacher] = $this->demoTeacherWithSampleScores();
        $otherTeacher = User::factory()->create();

        $this->actingAs($teacher)->get('/audit-logs')
            ->assertOk()
            ->assertSee('UPDATE_SCORE');

        $this->actingAs($teacher)->get('/audit-logs?action=UPDATE_SCORE')
            ->assertOk()
            ->assertSee('UPDATE_SCORE');

        // Guru lain tidak boleh melihat log milik guru demo
        $this->actingAs($otherTeacher)->get('/audit-logs')
            ->assertOk()
            ->assertDontSee('UPDATE_SCORE');
    }
}
