<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\GradeSummary;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Subject;
use App\Models\User;
use App\Services\GradeCalculationService;
use App\Services\ReportDescriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ProductivityFeaturesAuditTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: User, 2: Classroom, 3: Subject, 4: Student} */
    private function setupTeachers(): array
    {
        $this->seed(DatabaseSeeder::class);
        $a = User::where('email', 'guru@sekolah.sch.id')->firstOrFail();
        $b = User::factory()->create();

        return [
            $a,
            $b,
            Classroom::ownedBy($a->id)->firstOrFail(),
            Subject::ownedBy($a->id)->firstOrFail(),
            Student::ownedBy($a->id)->orderBy('full_name')->firstOrFail(),
        ];
    }

    private function teacherBResources(User $b): array
    {
        $year = AcademicYear::create(['user_id' => $b->id, 'year_label' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true]);
        $class = Classroom::create(['user_id' => $b->id, 'academic_year_id' => $year->id, 'name' => 'Kelas B-1']);
        $subject = Subject::create(['user_id' => $b->id, 'name' => 'IPA', 'kkm' => 70, 'rounding_mode' => 'decimal_2']);
        foreach ([['UH', 50], ['UAS', 50]] as $i => [$name, $weight]) {
            AssessmentComponent::create([
                'user_id' => $b->id, 'class_id' => $class->id, 'subject_id' => $subject->id,
                'name' => $name, 'weight_percentage' => $weight, 'sort_order' => $i + 1,
            ]);
        }
        $student = Student::create([
            'user_id' => $b->id, 'class_id' => $class->id, 'student_code' => 'B-001',
            'full_name' => 'Siswa Milik B', 'status' => 'active',
        ]);

        return [$year, $class, $subject, $student];
    }

    /** Siapkan nilai murni 62.00 (REMEDIAL, KKM 75) untuk $student. */
    private function seedOriginalScore(User $a, Classroom $class, Subject $subject, Student $student, array $values = [60, 60, 65]): void
    {
        $components = AssessmentComponent::ownedBy($a->id)->orderBy('sort_order')->get();
        $this->actingAs($a)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [$student->id => [
                $components[0]->id => $values[0],
                $components[1]->id => $values[1],
                $components[2]->id => $values[2],
            ]],
        ])->assertOk();
    }

    // ---------- 1. IDOR ----------

    public function test_copy_components_idor_all_four_ids_are_ownership_checked(): void
    {
        [$a, $b, $classA, $subjectA] = $this->setupTeachers();
        [, $classB, $subjectB] = $this->teacherBResources($b);
        $beforeA = AssessmentComponent::withTrashed()->where('user_id', $a->id)->count();
        $beforeB = AssessmentComponent::withTrashed()->where('user_id', $b->id)->count();

        // B mencoba mencuri bobot milik A (source_pair maupun field terpisah)
        $this->actingAs($b)->post('/components/copy', [
            'source_pair' => "{$classA->id}:{$subjectA->id}",
            'target_class_id' => $classB->id, 'target_subject_id' => $subjectB->id,
        ])->assertNotFound();
        $this->actingAs($b)->post('/components/copy', [
            'source_class_id' => $classA->id, 'source_subject_id' => $subjectA->id,
            'target_class_id' => $classB->id, 'target_subject_id' => $subjectB->id,
        ])->assertNotFound();

        // Campuran: sumber milik B, tujuan milik A (menimpa bobot A) -> harus 404
        $this->actingAs($b)->post('/components/copy', [
            'source_pair' => "{$classB->id}:{$subjectB->id}",
            'target_class_id' => $classA->id, 'target_subject_id' => $subjectA->id,
        ])->assertNotFound();

        // Hanya kelas sumber milik A (mapel milik B) / hanya mapel tujuan milik A
        $this->actingAs($b)->post('/components/copy', [
            'source_class_id' => $classA->id, 'source_subject_id' => $subjectB->id,
            'target_class_id' => $classB->id, 'target_subject_id' => $subjectB->id,
        ])->assertNotFound();
        $this->actingAs($b)->post('/components/copy', [
            'source_class_id' => $classB->id, 'source_subject_id' => $subjectB->id,
            'target_class_id' => $classB->id, 'target_subject_id' => $subjectA->id,
        ])->assertNotFound();

        // Input sampah ditolak validasi
        $this->actingAs($b)->post('/components/copy', [
            'source_pair' => "1;DROP TABLE users",
            'target_class_id' => $classB->id, 'target_subject_id' => $subjectB->id,
        ])->assertSessionHasErrors('source_pair');

        $this->assertSame($beforeA, AssessmentComponent::withTrashed()->where('user_id', $a->id)->count());
        $this->assertSame($beforeB, AssessmentComponent::withTrashed()->where('user_id', $b->id)->count());
        $this->assertSame(0, AssessmentComponent::where('user_id', $b->id)->where('name', 'Tugas Harian')->count());
    }

    public function test_copy_components_is_blocked_when_target_already_has_scores(): void
    {
        [$a, , $classA, $subjectA, $student] = $this->setupTeachers();
        $year = AcademicYear::ownedBy($a->id)->firstOrFail();
        $classB = Classroom::create(['user_id' => $a->id, 'academic_year_id' => $year->id, 'name' => 'Kelas 7-B']);

        // Isi bobot B lalu nilai di B, kemudian coba timpa dengan bobot A
        $this->actingAs($a)->post('/components/copy', [
            'source_pair' => "{$classA->id}:{$subjectA->id}",
            'target_class_id' => $classB->id, 'target_subject_id' => $subjectA->id,
        ])->assertSessionHasNoErrors();

        $studentB = Student::create(['user_id' => $a->id, 'class_id' => $classB->id, 'student_code' => 'X-1', 'full_name' => 'Siswa B', 'status' => 'active']);
        $compsB = AssessmentComponent::ownedBy($a->id)->where('class_id', $classB->id)->orderBy('sort_order')->get();
        $this->actingAs($a)->postJson('/grades/save', [
            'class_id' => $classB->id, 'subject_id' => $subjectA->id,
            'scores' => [$studentB->id => [$compsB[0]->id => 80, $compsB[1]->id => 80, $compsB[2]->id => 80]],
        ])->assertOk();

        $this->actingAs($a)->post('/components/copy', [
            'source_pair' => "{$classA->id}:{$subjectA->id}",
            'target_class_id' => $classB->id, 'target_subject_id' => $subjectA->id,
        ])->assertSessionHasErrors('copy');

        // Komponen dan nilai di B tetap utuh
        $this->assertSame(3, AssessmentComponent::ownedBy($a->id)->where('class_id', $classB->id)->count());
        $this->assertSame(3, StudentScore::where('student_id', $studentB->id)->whereNotNull('score')->count());
    }

    public function test_copy_students_idor_and_trashed_students_are_not_copied(): void
    {
        [$a, $b, $classA] = $this->setupTeachers();
        [, $classB] = $this->teacherBResources($b);
        $year = AcademicYear::ownedBy($a->id)->firstOrFail();
        $targetA = Classroom::create(['user_id' => $a->id, 'academic_year_id' => $year->id, 'name' => 'Kelas 7-A Genap']);

        // Tandai 2 siswa di kelas sumber sebagai terhapus (Tong Sampah) -> tidak boleh ikut tersalin
        $trashed = Student::ownedBy($a->id)->where('class_id', $classA->id)->whereIn('student_code', ['00102', '00103'])->get();
        $trashed->each->delete();

        // IDOR: B menyalin siswa A ke kelas B / A menyalin dari kelas B ke kelas A / kedua kelas milik A diserang oleh B
        $this->actingAs($b)->post('/students/copy', ['source_class_id' => $classA->id, 'target_class_id' => $classB->id])->assertNotFound();
        $this->actingAs($b)->post('/students/copy', ['source_class_id' => $classB->id, 'target_class_id' => $targetA->id])->assertNotFound();
        $this->actingAs($b)->post('/students/copy', ['source_class_id' => $classA->id, 'target_class_id' => $targetA->id])->assertNotFound();
        $this->actingAs($a)->post('/students/copy', ['source_class_id' => $classB->id, 'target_class_id' => $targetA->id])->assertNotFound();
        $this->assertSame(0, Student::ownedBy($a->id)->where('class_id', $targetA->id)->count());
        $this->assertSame(1, Student::ownedBy($b->id)->where('class_id', $classB->id)->count());

        // Validasi: kelas sama ditolak
        $this->actingAs($a)->post('/students/copy', ['source_class_id' => $classA->id, 'target_class_id' => $classA->id])
            ->assertSessionHasErrors('target_class_id');

        // Salin sah: hanya 3 siswa aktif tersalin
        $this->actingAs($a)->post('/students/copy', ['source_class_id' => $classA->id, 'target_class_id' => $targetA->id])
            ->assertRedirect("/students?class_id={$targetA->id}");

        $codes = Student::ownedBy($a->id)->where('class_id', $targetA->id)->orderBy('student_code')->pluck('student_code')->all();
        $this->assertSame(['00101', '00104', '00105'], $codes);
        $this->assertSame(0, Student::withTrashed()->where('class_id', $targetA->id)->whereNotNull('deleted_at')->count());

        // Menyalin dua kali tidak menghasilkan duplikat
        $this->actingAs($a)->post('/students/copy', ['source_class_id' => $classA->id, 'target_class_id' => $targetA->id])->assertRedirect();
        $this->assertSame(3, Student::ownedBy($a->id)->where('class_id', $targetA->id)->count());
    }

    public function test_copy_students_skips_codes_of_trashed_students_in_target_class(): void
    {
        [$a, , $classA] = $this->setupTeachers();
        $year = AcademicYear::ownedBy($a->id)->firstOrFail();
        $target = Classroom::create(['user_id' => $a->id, 'academic_year_id' => $year->id, 'name' => 'Target']);
        $old = Student::create(['user_id' => $a->id, 'class_id' => $target->id, 'student_code' => '00101', 'full_name' => 'Lama', 'status' => 'active']);
        $old->delete();

        $this->actingAs($a)->post('/students/copy', ['source_class_id' => $classA->id, 'target_class_id' => $target->id])->assertRedirect();

        // 00101 dilewati karena kodenya masih ada di Tong Sampah kelas tujuan (mencegah kode ganda saat dipulihkan)
        $this->assertSame(4, Student::ownedBy($a->id)->where('class_id', $target->id)->count());
        $this->assertSame(1, Student::withTrashed()->where('class_id', $target->id)->where('student_code', '00101')->count());
    }

    public function test_remedial_idor_cross_teacher_and_cross_class_manipulation(): void
    {
        [$a, $b, $classA, $subjectA, $studentA] = $this->setupTeachers();
        [, $classB, $subjectB, $studentB] = $this->teacherBResources($b);
        $this->seedOriginalScore($a, $classA, $subjectA, $studentA);
        $before = GradeSummary::where('student_id', $studentA->id)->firstOrFail()->only(['final_score', 'remedial_score', 'status']);
        $ruleBefore = $subjectA->fresh()->remedial_rule;

        $payload = fn (array $o = []) => array_merge([
            'class_id' => $classA->id, 'subject_id' => $subjectA->id, 'student_id' => $studentA->id,
            'remedial_score' => 100, 'remedial_rule' => 'highest',
        ], $o);

        // B menyerang data A (semua kombinasi)
        $this->actingAs($b)->post('/grades/remedial', $payload())->assertNotFound();
        // B memakai kelas & mapel miliknya sendiri tetapi student_id milik A
        $this->actingAs($b)->post('/grades/remedial', $payload(['class_id' => $classB->id, 'subject_id' => $subjectB->id]))->assertNotFound();
        // B memakai class_id milik A dengan mapel B
        $this->actingAs($b)->post('/grades/remedial', $payload(['subject_id' => $subjectB->id, 'student_id' => $studentB->id]))->assertNotFound();
        // A sendiri memakai student_id milik B (lintas-guru) dan mapel milik B
        $this->actingAs($a)->post('/grades/remedial', $payload(['student_id' => $studentB->id]))->assertNotFound();
        $this->actingAs($a)->post('/grades/remedial', $payload(['subject_id' => $subjectB->id]))->assertNotFound();

        // Tidak ada perubahan pada nilai A maupun aturan remedial mapel A
        $after = GradeSummary::where('student_id', $studentA->id)->firstOrFail()->only(['final_score', 'remedial_score', 'status']);
        $this->assertEquals($before, $after);
        $this->assertSame($ruleBefore, $subjectA->fresh()->remedial_rule);
        $this->assertDatabaseMissing('grade_summaries', ['student_id' => $studentB->id, 'remedial_score' => 100]);
    }

    // ---------- 2. XSS & Formula Injection ----------

    public function test_description_generator_is_safe_from_xss_inline_js_and_formula_injection(): void
    {
        [$a, , $class, $subject] = $this->setupTeachers();
        $evilName = "O'Brien \"<img src=x onerror=alert(1)>\"";
        $evilTopic = "');alert(1);//<script>alert(2)</script> =HYPERLINK(\"http://evil.test\")";
        $student = Student::create([
            'user_id' => $a->id, 'class_id' => $class->id, 'student_code' => '=cmd|calc',
            'full_name' => $evilName, 'status' => 'active',
        ]);
        $this->seedOriginalScore($a, $class, $subject, $student, [90, 90, 90]);

        $html = $this->actingAs($a)
            ->get('/reports?'.http_build_query(['class_id' => $class->id, 'subject_id' => $subject->id, 'topic' => $evilTopic]))
            ->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(2)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringNotContainsString('onclick=', $html);
        $this->assertStringContainsString('data-copy-text="', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(2)&lt;/script&gt;', $html);

        // Print view juga ter-escape
        $print = $this->actingAs($a)
            ->get('/reports/print?'.http_build_query(['class_id' => $class->id, 'subject_id' => $subject->id, 'topic' => $evilTopic]))
            ->getContent();
        $this->assertStringNotContainsString('<script>alert(2)</script>', $print);

        // Excel: tidak boleh ada sel berformula
        $xlsx = $this->actingAs($a)->get('/reports/export/excel?'.http_build_query(['class_id' => $class->id, 'subject_id' => $subject->id, 'topic' => $evilTopic]))->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'audit_').'.xlsx';
        file_put_contents($tmp, $xlsx->getContent());
        $sheet = IOFactory::load($tmp)->getActiveSheet();
        foreach ($sheet->getCoordinates() as $coordinate) {
            $this->assertNotSame('f', $sheet->getCell($coordinate)->getDataType(), "Sel {$coordinate} berformula");
        }
        @unlink($tmp);

        // CSV: sel diawali karakter formula harus diberi apostrof
        $csv = $this->actingAs($a)->get('/reports/export/csv?'.http_build_query(['class_id' => $class->id, 'subject_id' => $subject->id, 'topic' => $evilTopic]))->getContent();
        $this->assertStringContainsString("'=cmd|calc", $csv);

        // Service: karakter kontrol & newline dibuang, tidak merusak kalimat
        $result = (new ReportDescriptionService())->generate("Budi\nSantoso\t", 95.0, 75.0, "Mate\x00matika", "materi\r\npokok  ganda");
        $this->assertStringNotContainsString("\n", $result['description']);
        $this->assertStringNotContainsString("\x00", $result['description']);
        $this->assertStringContainsString('Budi Santoso', $result['description']);
        $this->assertStringContainsString('materi pokok ganda', $result['description']);
    }

    // ---------- 3. Rumus remedial ----------

    public function test_remedial_formula_boundaries_and_rules(): void
    {
        $svc = new GradeCalculationService();
        $kkm = 75.0;

        // cap_kkm: remedial >= KKM -> tepat KKM
        $r = $svc->applyRemedial(62.0, 88.0, $kkm, 'cap_kkm', 'decimal_2');
        $this->assertSame(75.0, $r['final_score']);
        $this->assertSame('TUNTAS', $r['status']);
        $this->assertTrue($r['is_remedial_passed']);
        $this->assertSame(62.0, $r['original_score']);

        // cap_kkm: remedial persis = KKM -> KKM
        $r = $svc->applyRemedial(62.0, 75.0, $kkm, 'cap_kkm', 'decimal_2');
        $this->assertSame(75.0, $r['final_score']);
        $this->assertSame('TUNTAS', $r['status']);

        // cap_kkm: remedial MASIH di bawah KKM -> TIDAK loncat ke KKM; ambil nilai remedial (lebih tinggi dari asli)
        $r = $svc->applyRemedial(62.0, 70.0, $kkm, 'cap_kkm', 'decimal_2');
        $this->assertSame(70.0, $r['final_score']);
        $this->assertSame('REMEDIAL', $r['status']);
        $this->assertFalse($r['is_remedial_passed']);

        // cap_kkm: remedial 74.99 (tepat di bawah KKM) tidak boleh dibulatkan menjadi lulus
        $r = $svc->applyRemedial(62.0, 74.99, $kkm, 'cap_kkm', 'decimal_2');
        $this->assertSame(74.99, $r['final_score']);
        $this->assertSame('REMEDIAL', $r['status']);

        // Remedial lebih rendah dari nilai asli: nilai akhir tidak turun
        $r = $svc->applyRemedial(62.0, 50.0, $kkm, 'cap_kkm', 'decimal_2');
        $this->assertSame(62.0, $r['final_score']);
        $r = $svc->applyRemedial(62.0, 50.0, $kkm, 'highest', 'decimal_2');
        $this->assertSame(62.0, $r['final_score']);

        // highest: ambil tertinggi, tanpa dibatasi KKM
        $r = $svc->applyRemedial(62.0, 88.0, $kkm, 'highest', 'decimal_2');
        $this->assertSame(88.0, $r['final_score']);
        $this->assertSame('TUNTAS', $r['status']);

        // Nilai remedial 0 adalah nilai sah (bukan NULL)
        $r = $svc->applyRemedial(62.0, 0.0, $kkm, 'highest', 'decimal_2');
        $this->assertSame(0.0, $r['remedial_score']);
        $this->assertSame(62.0, $r['final_score']);

        // Tanpa remedial -> tetap REMEDIAL; nilai asli >= KKM -> remedial diabaikan
        $r = $svc->applyRemedial(62.0, null, $kkm, 'cap_kkm', 'decimal_2');
        $this->assertSame('REMEDIAL', $r['status']);
        $this->assertNull($r['remedial_score']);
        $r = $svc->applyRemedial(80.0, 100.0, $kkm, 'highest', 'decimal_2');
        $this->assertSame(80.0, $r['final_score']);
        $this->assertNull($r['remedial_score']);

        // Aturan tidak sah dinormalisasi ke cap_kkm (tidak pernah "meloloskan" nilai)
        $r = $svc->applyRemedial(62.0, 90.0, $kkm, 'evil', 'decimal_2');
        $this->assertSame('cap_kkm', $r['remedial_rule']);
        $this->assertSame(75.0, $r['final_score']);

        // Pembulatan nearest_int tetap konsisten dengan KKM desimal
        $r = $svc->applyRemedial(62.0, 90.0, 74.5, 'cap_kkm', 'nearest_int');
        $this->assertSame(75.0, $r['final_score']);
    }

    public function test_remedial_endpoint_validation_and_end_to_end_edge_cases(): void
    {
        [$a, , $class, $subject, $student] = $this->setupTeachers();
        $this->seedOriginalScore($a, $class, $subject, $student); // asli 62.00
        $post = fn (array $o) => $this->actingAs($a)->post('/grades/remedial', array_merge([
            'class_id' => $class->id, 'subject_id' => $subject->id, 'student_id' => $student->id,
            'remedial_score' => 70, 'remedial_rule' => 'cap_kkm',
        ], $o));

        // Validasi ketat
        foreach ([101, -1, 'abc', '1e3', ['x']] as $bad) {
            $post(['remedial_score' => $bad])->assertSessionHasErrors('remedial_score');
        }
        $post(['remedial_rule' => 'evil'])->assertSessionHasErrors('remedial_rule');
        $post(['remedial_rule' => ''])->assertSessionHasErrors('remedial_rule');
        $this->assertNull(GradeSummary::where('student_id', $student->id)->firstOrFail()->remedial_score);

        // cap_kkm dengan remedial 70 (< KKM) -> akhir 70, tetap REMEDIAL
        $post(['remedial_score' => 70])->assertRedirect()->assertSessionHasNoErrors();
        $s = GradeSummary::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('62.00', (string) $s->original_score);
        $this->assertSame('70.00', (string) $s->final_score);
        $this->assertSame('REMEDIAL', $s->status);
        $this->assertFalse($s->is_remedial_passed);

        // Remedial 0 sah & tidak menurunkan nilai
        $post(['remedial_score' => 0])->assertSessionHasNoErrors();
        $s->refresh();
        $this->assertSame('0.00', (string) $s->remedial_score);
        $this->assertSame('62.00', (string) $s->final_score);

        // Reset (kosongkan) -> kembali ke nilai murni, remedial NULL
        $post(['remedial_score' => ''])->assertSessionHasNoErrors();
        $s->refresh();
        $this->assertNull($s->remedial_score);
        $this->assertSame('62.00', (string) $s->final_score);
        $this->assertSame('REMEDIAL', $s->status);

        // Lulus via remedial, lalu nilai komponen diperbaiki hingga asli >= KKM: remedial otomatis dibersihkan
        $post(['remedial_score' => 90, 'remedial_rule' => 'cap_kkm']);
        $this->assertSame('75.00', (string) $s->fresh()->final_score);
        $this->seedOriginalScore($a, $class, $subject, $student, [90, 90, 90]);
        $s->refresh();
        $this->assertSame('90.00', (string) $s->final_score);
        $this->assertSame('TUNTAS', $s->status);
        $this->assertNull($s->remedial_score);
        $this->assertFalse($s->is_remedial_passed);

        // Siswa sudah tuntas -> remedial ditolak
        $post(['remedial_score' => 100])->assertSessionHasErrors('remedial');

        // Nilai komponen belum lengkap -> remedial ditolak
        $other = Student::ownedBy($a->id)->where('id', '!=', $student->id)->firstOrFail();
        $this->actingAs($a)->post('/grades/remedial', [
            'class_id' => $class->id, 'subject_id' => $subject->id, 'student_id' => $other->id,
            'remedial_score' => 80, 'remedial_rule' => 'highest',
        ])->assertSessionHasErrors('remedial');
    }

    // ---------- 3b. Bulk fill & draft (statis) ----------

    public function test_bulk_fill_and_draft_scripts_follow_security_and_localstorage_rules(): void
    {
        [$a, , $class, $subject] = $this->setupTeachers();
        $html = $this->actingAs($a)->get("/grades?class_id={$class->id}&subject_id={$subject->id}")->assertOk()->getContent();

        // Tidak ada JS inline pada atribut HTML
        $this->assertStringNotContainsString('onclick=', $html);
        $this->assertStringNotContainsString('onsubmit=', $html);
        $this->assertStringNotContainsString('onchange=', $html);

        // Key draf spesifik user/kelas/mapel
        $this->assertStringContainsString('draft_scores_${userId}_${classId}_${subjectId}', $html);
        $this->assertStringContainsString("const userId = {$a->id};", $html);

        // Isi massal: validasi angka 0-100 (maks 2 desimal), hanya sel kosong, memicu persistDraft
        $this->assertStringContainsString('/^\d+(\.\d{1,2})?$/.test(raw)', $html);
        $this->assertStringContainsString("cell.value.trim() === ''", $html);
        $this->assertMatchesRegularExpression('/cell\.value = raw;.*?persistDraft\(\);/s', $html);

        // Draf dimerge (tidak menimpa draf siswa lain) dan hanya draf yang tersimpan yang dihapus
        $this->assertStringContainsString('const merged = readDraft();', $html);
        $this->assertStringContainsString('clearSavedDraft(scores);', $html);
    }

    public function test_bulk_fill_inline_script_has_valid_javascript_syntax(): void
    {
        [$a, , $class, $subject] = $this->setupTeachers();
        $html = $this->actingAs($a)->get("/grades?class_id={$class->id}&subject_id={$subject->id}")->getContent();

        preg_match_all('#<script>(.*?)</script>#s', $html, $m);
        $this->assertNotEmpty($m[1]);

        $node = trim((string) shell_exec('command -v node'));
        if ($node === '') {
            $this->markTestSkipped('Node.js tidak tersedia untuk pengecekan sintaks.');
        }

        foreach ($m[1] as $i => $js) {
            $file = tempnam(sys_get_temp_dir(), 'js_').'.js';
            file_put_contents($file, $js);
            exec(escapeshellarg($node).' --check '.escapeshellarg($file).' 2>&1', $out, $code);
            @unlink($file);
            $this->assertSame(0, $code, "Sintaks JS inline #{$i} tidak valid: ".implode("\n", $out));
        }
    }

    // ---------- 4. Transaksi & duplikasi ----------

    public function test_bulk_copy_operations_are_atomic_and_keep_unique_codes(): void
    {
        [$a, , $classA, $subjectA] = $this->setupTeachers();
        $year = AcademicYear::ownedBy($a->id)->firstOrFail();

        // Sumber punya dua siswa dengan kode yang sama (data lama) -> hanya satu yang disalin
        Student::create(['user_id' => $a->id, 'class_id' => $classA->id, 'student_code' => '00101', 'full_name' => 'Kembar', 'status' => 'active']);
        $target = Classroom::create(['user_id' => $a->id, 'academic_year_id' => $year->id, 'name' => 'Target']);

        $this->actingAs($a)->post('/students/copy', ['source_class_id' => $classA->id, 'target_class_id' => $target->id])->assertRedirect();

        $codes = Student::ownedBy($a->id)->where('class_id', $target->id)->pluck('student_code');
        $this->assertSame($codes->count(), $codes->unique()->count());
        $this->assertSame(5, $codes->count());

        // Salin bobot ke kombinasi kosong: total tepat 100% dan tercatat di audit log
        $classC = Classroom::create(['user_id' => $a->id, 'academic_year_id' => $year->id, 'name' => 'Kelas C']);
        $this->actingAs($a)->post('/components/copy', [
            'source_pair' => "{$classA->id}:{$subjectA->id}",
            'target_class_id' => $classC->id, 'target_subject_id' => $subjectA->id,
        ])->assertSessionHasNoErrors();
        $sum = AssessmentComponent::ownedBy($a->id)->where('class_id', $classC->id)->sum('weight_percentage');
        $this->assertEquals(100.0, (float) $sum);

        // Sumber tanpa komponen -> ditolak tanpa mengubah tujuan
        $classD = Classroom::create(['user_id' => $a->id, 'academic_year_id' => $year->id, 'name' => 'Kelas D']);
        $this->actingAs($a)->post('/components/copy', [
            'source_pair' => "{$classD->id}:{$subjectA->id}",
            'target_class_id' => $classC->id, 'target_subject_id' => $subjectA->id,
        ])->assertSessionHasErrors('copy');
        $this->assertSame(3, AssessmentComponent::ownedBy($a->id)->where('class_id', $classC->id)->count());
    }
}
