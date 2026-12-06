<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\GradeSummary;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\ReportDescriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class TeacherProductivityFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function demoTeacher(): User
    {
        $this->seed(DatabaseSeeder::class);

        return User::where('email', 'guru@sekolah.sch.id')->firstOrFail();
    }

    public function test_feature_1_report_description_generator_rules_and_export(): void
    {
        $service = new ReportDescriptionService();
        $topic = 'operasi hitung bilangan bulat dan pecahan';

        $sb = $service->generate('Budi', 92.0, 75.0, 'Matematika', $topic);
        $this->assertSame('Sangat Baik', $sb['predicate']);
        $this->assertStringContainsString('sangat baik', $sb['description']);

        $baik = $service->generate('Budi', 82.0, 75.0, 'Matematika', $topic);
        $this->assertSame('Baik', $baik['predicate']);
        $this->assertStringContainsString('penguasaan yang baik', $baik['description']);

        $cukup = $service->generate('Budi', 76.0, 75.0, 'Matematika', $topic);
        $this->assertSame('Cukup', $cukup['predicate']);
        $this->assertStringContainsString('cukup baik', $cukup['description']);

        $bimbingan = $service->generate('Budi', 65.0, 75.0, 'Matematika', $topic);
        $this->assertSame('Perlu Bimbingan', $bimbingan['predicate']);
        $this->assertStringContainsString('perlu bimbingan', $bimbingan['description']);

        // Integrasi halaman Rekap, Print View, dan Export Excel
        $teacher = $this->demoTeacher();
        $class = Classroom::ownedBy($teacher->id)->firstOrFail();
        $subject = Subject::ownedBy($teacher->id)->firstOrFail();
        $components = AssessmentComponent::ownedBy($teacher->id)->orderBy('sort_order')->get();
        $student = Student::ownedBy($teacher->id)->orderBy('full_name')->firstOrFail();

        $this->actingAs($teacher)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [
                $student->id => [
                    $components[0]->id => 95,
                    $components[1]->id => 92,
                    $components[2]->id => 90,
                ],
            ],
        ])->assertOk();

        $this->actingAs($teacher)
            ->get('/reports?'.http_build_query([
                'class_id' => $class->id,
                'subject_id' => $subject->id,
                'topic' => $topic,
            ]))
            ->assertOk()
            ->assertSee('data-copy-text=', false)
            ->assertSee('Salin Teks')
            ->assertSee('penguasaan yang sangat baik');

        // Export Excel dengan deskripsi rapor
        $xlsx = $this->actingAs($teacher)
            ->get('/reports/export/excel?'.http_build_query([
                'class_id' => $class->id,
                'subject_id' => $subject->id,
                'topic' => $topic,
            ]))
            ->assertOk();

        $tmp = tempnam(sys_get_temp_dir(), 'desc_xlsx_').'.xlsx';
        file_put_contents($tmp, $xlsx->getContent());
        $sheet = IOFactory::load($tmp)->getActiveSheet();
        $this->assertSame('Deskripsi Rapor', (string) $sheet->getCell('J9')->getValue());
        $this->assertStringContainsString('sangat baik', (string) $sheet->getCell('J10')->getValue());
        @unlink($tmp);
    }

    public function test_feature_2_remedial_cap_kkm_and_highest_preserve_original_score_and_block_idor(): void
    {
        $teacher = $this->demoTeacher();
        $class = Classroom::ownedBy($teacher->id)->firstOrFail();
        $subject = Subject::ownedBy($teacher->id)->firstOrFail(); // KKM 75
        $components = AssessmentComponent::ownedBy($teacher->id)->orderBy('sort_order')->get();
        $student = Student::ownedBy($teacher->id)->orderBy('full_name')->firstOrFail();

        // Nilai murni: 60*0.3 + 60*0.3 + 65*0.4 = 18 + 18 + 26 = 62.00 (REMEDIAL)
        $this->actingAs($teacher)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [
                $student->id => [
                    $components[0]->id => 60,
                    $components[1]->id => 60,
                    $components[2]->id => 65,
                ],
            ],
        ])->assertOk();

        // 1. Aturan cap_kkm: remedial 88 -> nilai akhir mentok 75, nilai asli 62 tetap tersimpan
        $this->actingAs($teacher)->post('/grades/remedial', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'student_id' => $student->id,
            'remedial_score' => 88,
            'remedial_rule' => 'cap_kkm',
        ])->assertRedirect();

        $summary = GradeSummary::where('student_id', $student->id)->where('subject_id', $subject->id)->firstOrFail();
        $this->assertSame('62.00', (string) $summary->original_score);
        $this->assertSame('88.00', (string) $summary->remedial_score);
        $this->assertSame('cap_kkm', $summary->remedial_rule);
        $this->assertSame('75.00', (string) $summary->final_score);
        $this->assertSame('TUNTAS', $summary->status);
        $this->assertTrue($summary->is_remedial_passed);

        // 2. Aturan highest: remedial 88 -> nilai akhir 88, nilai asli tetap 62
        $this->actingAs($teacher)->post('/grades/remedial', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'student_id' => $student->id,
            'remedial_score' => 88,
            'remedial_rule' => 'highest',
        ])->assertRedirect();

        $summary->refresh();
        $this->assertSame('62.00', (string) $summary->original_score);
        $this->assertSame('88.00', (string) $summary->final_score);
        $this->assertTrue($summary->is_remedial_passed);

        // Export Excel menampilkan histori Nilai Murni, Nilai Remedial, dan TUNTAS (REMEDIAL)
        $xlsx = $this->actingAs($teacher)
            ->get("/reports/export/excel?class_id={$class->id}&subject_id={$subject->id}")
            ->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'rem_xlsx_').'.xlsx';
        file_put_contents($tmp, $xlsx->getContent());
        $sheet = IOFactory::load($tmp)->getActiveSheet();
        $this->assertSame('Nilai Murni', (string) $sheet->getCell('H9')->getValue());
        $this->assertSame('Nilai Remedial', (string) $sheet->getCell('I9')->getValue());
        $this->assertSame('TUNTAS (REMEDIAL)', (string) $sheet->getCell('K10')->getValue());
        @unlink($tmp);

        // Anti-IDOR: guru lain tidak bisa mengubah remedial siswa guru A
        $otherTeacher = User::factory()->create();
        $this->actingAs($otherTeacher)->post('/grades/remedial', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'student_id' => $student->id,
            'remedial_score' => 100,
            'remedial_rule' => 'highest',
        ])->assertNotFound();
    }

    public function test_feature_3_copy_components_from_another_class_and_block_idor(): void
    {
        $teacher = $this->demoTeacher();
        $year = AcademicYear::ownedBy($teacher->id)->firstOrFail();
        $classA = Classroom::ownedBy($teacher->id)->firstOrFail();
        $subject = Subject::ownedBy($teacher->id)->firstOrFail();

        $classB = Classroom::create([
            'user_id' => $teacher->id,
            'academic_year_id' => $year->id,
            'name' => 'Kelas 7-B',
        ]);

        $this->actingAs($teacher)->post('/components/copy', [
            'source_pair' => "{$classA->id}:{$subject->id}",
            'target_class_id' => $classB->id,
            'target_subject_id' => $subject->id,
        ])->assertRedirect();

        $copied = AssessmentComponent::ownedBy($teacher->id)
            ->where('class_id', $classB->id)
            ->where('subject_id', $subject->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(3, $copied);
        $this->assertEquals(100.0, (float) $copied->sum('weight_percentage'));
        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'COPY_COMPONENTS')->exists());

        // Anti-IDOR: guru lain tidak bisa menyalin komponen dari kelas guru A
        $otherTeacher = User::factory()->create();
        $otherYear = AcademicYear::create([
            'user_id' => $otherTeacher->id,
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $otherClass = Classroom::create([
            'user_id' => $otherTeacher->id,
            'academic_year_id' => $otherYear->id,
            'name' => 'Kelas 8-A',
        ]);
        $otherSubject = Subject::create([
            'user_id' => $otherTeacher->id,
            'name' => 'IPA',
            'kkm' => 75,
            'rounding_mode' => 'decimal_2',
        ]);

        $this->actingAs($otherTeacher)->post('/components/copy', [
            'source_pair' => "{$classA->id}:{$subject->id}",
            'target_class_id' => $otherClass->id,
            'target_subject_id' => $otherSubject->id,
        ])->assertNotFound();
    }

    public function test_feature_4_bulk_fill_controls_render_cleanly_without_inline_js(): void
    {
        $teacher = $this->demoTeacher();
        $html = $this->actingAs($teacher)->get('/grades')->assertOk()->getContent();

        $this->assertStringContainsString('data-bulk-fill-btn=', $html);
        $this->assertStringContainsString('id="bulk-fill-bar"', $html);
        $this->assertStringContainsString('id="bulk-fill-apply-btn"', $html);
        $this->assertStringNotContainsString('onclick=', $html);
    }

    public function test_feature_5_copy_students_to_new_class_skips_duplicates_and_blocks_idor(): void
    {
        $teacher = $this->demoTeacher();
        $yearGenap = AcademicYear::create([
            'user_id' => $teacher->id,
            'year_label' => '2026/2027',
            'semester' => 'Genap',
            'is_active' => false,
        ]);
        $sourceClass = Classroom::ownedBy($teacher->id)->firstOrFail(); // 5 siswa aktif (00101..00105)
        $targetClass = Classroom::create([
            'user_id' => $teacher->id,
            'academic_year_id' => $yearGenap->id,
            'name' => 'Kelas 7-A Genap',
        ]);

        // Tandai 1 siswa sudah ada di kelas tujuan (duplikat) & 1 siswa di kelas sumber sudah pindah (tidak boleh ikut tersalin)
        Student::create([
            'user_id' => $teacher->id,
            'class_id' => $targetClass->id,
            'student_code' => '00101',
            'full_name' => 'Ahmad Fauzi',
            'status' => 'active',
        ]);
        Student::ownedBy($teacher->id)
            ->where('class_id', $sourceClass->id)
            ->where('student_code', '00105')
            ->update(['status' => 'moved']);

        $this->actingAs($teacher)->post('/students/copy', [
            'source_class_id' => $sourceClass->id,
            'target_class_id' => $targetClass->id,
        ])->assertRedirect("/students?class_id={$targetClass->id}");

        // Target harus berisi: 00101 (lama) + 00102, 00103, 00104 (disalin) = 4 siswa; 00105 (moved) tidak disalin
        $targetCodes = Student::ownedBy($teacher->id)
            ->where('class_id', $targetClass->id)
            ->orderBy('student_code')
            ->pluck('student_code')
            ->all();

        $this->assertSame(['00101', '00102', '00103', '00104'], $targetCodes);
        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'COPY_STUDENTS')->exists());

        // Anti-IDOR: guru lain tidak bisa menyalin siswa dari kelas guru A
        $otherTeacher = User::factory()->create();
        $otherYear = AcademicYear::create([
            'user_id' => $otherTeacher->id,
            'year_label' => '2026/2027',
            'semester' => 'Genap',
            'is_active' => true,
        ]);
        $otherClass = Classroom::create([
            'user_id' => $otherTeacher->id,
            'academic_year_id' => $otherYear->id,
            'name' => 'Kelas 8-B',
        ]);

        $this->actingAs($otherTeacher)->post('/students/copy', [
            'source_class_id' => $sourceClass->id,
            'target_class_id' => $otherClass->id,
        ])->assertNotFound();
    }

    public function test_panduan_page_includes_5_productivity_feature_tips(): void
    {
        $teacher = $this->demoTeacher();

        $this->actingAs($teacher)->get('/panduan')
            ->assertOk()
            ->assertSee('5 Fitur Praktis untuk Menghemat Waktu Guru')
            ->assertSee('Generator Deskripsi Rapor Otomatis')
            ->assertSee('Pencatatan Nilai Remedial')
            ->assertSee('Salin Pengaturan Bobot dari Kelas Lain')
            ->assertSee('Isi Nilai Massal')
            ->assertSee('Salin Daftar Siswa ke Kelas / Semester Baru');
    }
}
