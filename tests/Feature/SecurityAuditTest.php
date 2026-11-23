<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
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

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: User} guru A (data demo) dan guru B (penyerang) */
    private function twoTeachers(): array
    {
        $this->seed(DatabaseSeeder::class);

        return [
            User::where('email', 'guru@sekolah.sch.id')->firstOrFail(),
            User::factory()->create(),
        ];
    }

    public function test_idor_every_resource_route_returns_404_for_other_teachers_data(): void
    {
        [$a, $b] = $this->twoTeachers();
        $year = AcademicYear::ownedBy($a->id)->firstOrFail();
        $class = Classroom::ownedBy($a->id)->firstOrFail();
        $subject = Subject::ownedBy($a->id)->firstOrFail();
        $student = Student::ownedBy($a->id)->firstOrFail();
        $component = AssessmentComponent::ownedBy($a->id)->firstOrFail();

        $this->actingAs($b);

        // Update / hapus / aktifkan
        $this->put("/academic-years/{$year->id}", ['year_label' => 'X', 'semester' => 'Ganjil'])->assertNotFound();
        $this->post("/academic-years/{$year->id}/activate")->assertNotFound();
        $this->delete("/academic-years/{$year->id}")->assertNotFound();
        $this->put("/classes/{$class->id}", ['name' => 'X', 'academic_year_id' => $year->id])->assertNotFound();
        $this->delete("/classes/{$class->id}")->assertNotFound();
        $this->put("/subjects/{$subject->id}", ['name' => 'X', 'kkm' => 70, 'rounding_mode' => 'decimal_2'])->assertNotFound();
        $this->delete("/subjects/{$subject->id}")->assertNotFound();
        $this->put("/students/{$student->id}", ['class_id' => $class->id, 'student_code' => 'Z', 'full_name' => 'X', 'status' => 'active'])->assertNotFound();
        $this->delete("/students/{$student->id}")->assertNotFound();

        // Payload manipulasi: guru B menyuntik class_id milik A saat membuat siswa / kelas
        $this->post('/students', ['class_id' => $class->id, 'full_name' => 'Hack', 'status' => 'active'])->assertNotFound();
        $this->post('/classes', ['name' => 'Hack', 'academic_year_id' => $year->id])->assertNotFound();

        // Komponen & nilai
        $this->post('/components/batch', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'components' => [['id' => $component->id, 'name' => 'Hack', 'weight_percentage' => 100]],
        ])->assertNotFound();
        $this->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [$student->id => [$component->id => 99]],
        ])->assertNotFound();

        // Export, print
        $this->get("/reports/export/excel?class_id={$class->id}&subject_id={$subject->id}")->assertNotFound();
        $this->get("/reports/export/csv?class_id={$class->id}&subject_id={$subject->id}")->assertNotFound();
        $this->get("/reports/print?class_id={$class->id}&subject_id={$subject->id}")->assertNotFound();

        // Import: kelas tujuan milik guru lain
        $csv = UploadedFile::fake()->createWithContent('s.csv', "student_code,full_name\n1,Hack");
        $this->post('/students/import/preview', ['class_id' => $class->id, 'file' => $csv])->assertNotFound();

        // Tong sampah: restore data guru lain
        $student->delete();
        $this->post("/trash/student/{$student->id}/restore")->assertNotFound();

        // Safety backup milik guru lain tidak dapat diunduh (nama file ditebak)
        Storage::fake('local');
        Storage::disk('local')->put("safety_backups/user_{$a->id}/pre_restore_20260101_000000_abcdef.json", '{}');
        $this->get('/backups/safety/pre_restore_20260101_000000_abcdef.json')->assertNotFound();
        $this->get('/backups/safety/..%2F..%2F.env')->assertNotFound();

        // Data guru A tidak berubah sedikit pun
        $this->assertDatabaseHas('subjects', ['id' => $subject->id, 'name' => $subject->name, 'deleted_at' => null]);
        $this->assertDatabaseHas('classes', ['id' => $class->id, 'name' => $class->name, 'deleted_at' => null]);
        $this->assertSame(0, \App\Models\StudentScore::count());
    }

    public function test_guest_cannot_access_any_protected_route(): void
    {
        foreach (['/dashboard', '/profile', '/academic-years', '/classes', '/subjects', '/students', '/students/import',
            '/trash', '/components', '/grades', '/reports', '/backups', '/audit-logs', '/panduan'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
        $this->post('/grades/save', [])->assertRedirect('/login');
        $this->get('/backups/download')->assertRedirect('/login');
    }

    public function test_csrf_is_enforced_on_state_changing_requests(): void
    {
        [$a] = $this->twoTeachers();

        // Middleware CSRF dilewati otomatis pada env "testing"; paksa env non-testing agar proteksi aktif
        $this->app->instance('env', 'local');

        $this->actingAs($a)->post('/logout')->assertStatus(419);
        $this->assertAuthenticated();

        $this->actingAs($a)->delete('/classes/1')->assertStatus(419);
        $this->actingAs($a)->postJson('/grades/save', [])->assertStatus(419);

        // Dengan token valid, request diterima
        $this->actingAs($a)->withSession(['_token' => 'tok'])
            ->post('/logout', ['_token' => 'tok'])
            ->assertRedirect('/login');
    }

    public function test_login_is_rate_limited(): void
    {
        $this->seed(DatabaseSeeder::class);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => 'guru@sekolah.sch.id', 'password' => 'salah'.$i]);
        }

        $this->post('/login', ['email' => 'guru@sekolah.sch.id', 'password' => 'password123'])
            ->assertStatus(429);
        $this->assertGuest();
    }

    public function test_soft_deleted_class_students_are_excluded_from_lists_stats_and_dashboard(): void
    {
        [$a] = $this->twoTeachers();
        $class = Classroom::ownedBy($a->id)->firstOrFail();

        $this->actingAs($a)->delete("/classes/{$class->id}")->assertRedirect();

        $this->actingAs($a)->get('/students?class_id=all')
            ->assertOk()
            ->assertDontSee('Ahmad Fauzi');

        $this->actingAs($a)->get('/dashboard')->assertOk();
        $dashboardHtml = $this->actingAs($a)->get('/dashboard')->getContent();
        // Kartu "Total Siswa" harus 0 karena kelasnya di Tong Sampah
        $this->assertMatchesRegularExpression('/Total Siswa<\/div>\s*<div class="mt-1 text-2xl font-bold text-slate-900">0</', $dashboardHtml);

        // Siswa soft-deleted tidak masuk statistik rekap
        $class->restore();
        $subject = Subject::ownedBy($a->id)->firstOrFail();
        $student = Student::ownedBy($a->id)->firstOrFail();
        $student->delete();

        $this->actingAs($a)->get("/grades?class_id={$class->id}&subject_id={$subject->id}")
            ->assertOk()
            ->assertDontSee($student->full_name);
    }

    public function test_save_scores_requires_100_percent_weight_on_server_and_is_atomic(): void
    {
        [$a] = $this->twoTeachers();
        $class = Classroom::ownedBy($a->id)->firstOrFail();
        $subject = Subject::ownedBy($a->id)->firstOrFail();
        $components = AssessmentComponent::ownedBy($a->id)->orderBy('sort_order')->get();
        $student = Student::ownedBy($a->id)->firstOrFail();

        // Satu nilai valid + satu nilai di luar rentang -> seluruh transaksi harus ditolak, tidak ada yang tersimpan
        $this->actingAs($a)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [$student->id => [$components[0]->id => 80, $components[1]->id => 150]],
        ])->assertStatus(422);
        $this->assertSame(0, \App\Models\StudentScore::count());

        // Nilai non-numerik (injeksi) ditolak
        $this->actingAs($a)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [$student->id => [$components[0]->id => "80'; DROP TABLE users;--"]],
        ])->assertStatus(422);
        $this->assertDatabaseHas('users', ['id' => $a->id]);

        // Komponen soft-deleted tidak boleh dipakai sebagai target nilai
        $components[2]->delete();
        $this->actingAs($a)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [$student->id => [$components[0]->id => 80]],
        ])->assertStatus(422);
    }

    public function test_empty_cell_is_stored_as_null_and_never_as_zero(): void
    {
        [$a] = $this->twoTeachers();
        $class = Classroom::ownedBy($a->id)->firstOrFail();
        $subject = Subject::ownedBy($a->id)->firstOrFail();
        $components = AssessmentComponent::ownedBy($a->id)->orderBy('sort_order')->get();
        $student = Student::ownedBy($a->id)->firstOrFail();

        $this->actingAs($a)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [$student->id => [
                $components[0]->id => '',
                $components[1]->id => null,
                $components[2]->id => '0',
            ]],
        ])->assertOk()
            ->assertJsonPath("summaries.{$student->id}.status", 'BELUM_LENGKAP')
            ->assertJsonPath("summaries.{$student->id}.final_score", null);

        $rows = \App\Models\StudentScore::where('student_id', $student->id)->orderBy('component_id')->get()->keyBy('component_id');
        $this->assertNull($rows[$components[0]->id]->score);
        $this->assertNull($rows[$components[1]->id]->score);
        $this->assertSame('0.00', (string) $rows[$components[2]->id]->score);
    }

    public function test_blade_escapes_malicious_names_and_confirm_dialogs_have_no_inline_js(): void
    {
        [$a] = $this->twoTeachers();
        $class = Classroom::ownedBy($a->id)->firstOrFail();

        $payload = "');alert(document.cookie);//<script>alert(1)</script>";
        Student::create([
            'user_id' => $a->id,
            'class_id' => $class->id,
            'student_code' => 'XSS-1',
            'full_name' => $payload,
            'status' => 'active',
        ]);

        $html = $this->actingAs($a)->get("/students?class_id={$class->id}")->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('onsubmit=', $html);
        $this->assertStringContainsString('data-confirm=', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function test_excel_and_csv_exports_neutralize_formula_injection(): void
    {
        [$a] = $this->twoTeachers();
        $class = Classroom::ownedBy($a->id)->firstOrFail();
        $subject = Subject::ownedBy($a->id)->firstOrFail();

        Student::create([
            'user_id' => $a->id,
            'class_id' => $class->id,
            'student_code' => '=1+1',
            'full_name' => '=HYPERLINK("http://evil.test","klik")',
            'status' => 'active',
        ]);

        $xlsx = $this->actingAs($a)->get("/reports/export/excel?class_id={$class->id}&subject_id={$subject->id}");
        $xlsx->assertOk();
        $tmp = tempnam(sys_get_temp_dir(), 'inj_').'.xlsx';
        file_put_contents($tmp, $xlsx->getContent());
        $sheet = IOFactory::load($tmp)->getActiveSheet();

        $foundText = false;
        foreach ($sheet->getCoordinates() as $coordinate) {
            $cell = $sheet->getCell($coordinate);
            $this->assertNotSame('f', $cell->getDataType(), "Sel {$coordinate} tidak boleh berupa formula");
            if (str_contains((string) $cell->getValue(), 'HYPERLINK')) {
                $foundText = true;
            }
        }
        $this->assertTrue($foundText);
        @unlink($tmp);

        $csv = $this->actingAs($a)->get("/reports/export/csv?class_id={$class->id}&subject_id={$subject->id}")->getContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'=1+1", $csv);
    }

    public function test_import_rejects_wrong_extension_oversize_and_too_many_rows(): void
    {
        [$a] = $this->twoTeachers();
        $class = Classroom::ownedBy($a->id)->firstOrFail();

        $this->actingAs($a)->post('/students/import/preview', [
            'class_id' => $class->id,
            'file' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($a)->post('/students/import/preview', [
            'class_id' => $class->id,
            'file' => UploadedFile::fake()->create('besar.csv', 6000, 'text/csv'),
        ])->assertSessionHasErrors('file');

        $lines = ['student_code,full_name'];
        for ($i = 1; $i <= 1100; $i++) {
            $lines[] = "N{$i},Siswa {$i}";
        }
        $this->actingAs($a)->post('/students/import/preview', [
            'class_id' => $class->id,
            'file' => UploadedFile::fake()->createWithContent('banyak.csv', implode("\n", $lines)),
        ])->assertRedirect('/students/import')->assertSessionHasErrors('file');
    }

    public function test_restore_rejects_malformed_oversized_and_wrong_type_backups_without_touching_data(): void
    {
        Storage::fake('local');
        [$a] = $this->twoTeachers();
        $before = Student::ownedBy($a->id)->count();

        $download = $this->actingAs($a)->get('/backups/download')->getContent();
        $good = json_decode($download, true);

        // Ekstensi salah
        $this->actingAs($a)->post('/backups/restore', [
            'backup_file' => UploadedFile::fake()->createWithContent('backup.php', $download),
            'confirm_restore' => '1',
        ])->assertSessionHasErrors('backup_file');

        // Enum tidak valid
        $bad = $good;
        $bad['data']['subjects'][0]['rounding_mode'] = 'DROP';
        $this->actingAs($a)->post('/backups/restore', [
            'backup_file' => UploadedFile::fake()->createWithContent('backup.json', json_encode($bad)),
            'confirm_restore' => '1',
        ])->assertSessionHasErrors('backup_file');

        // Nilai di luar rentang
        $bad = $good;
        $bad['data']['assessment_components'][0]['weight_percentage'] = 500;
        $this->actingAs($a)->post('/backups/restore', [
            'backup_file' => UploadedFile::fake()->createWithContent('backup.json', json_encode($bad)),
            'confirm_restore' => '1',
        ])->assertSessionHasErrors('backup_file');

        // Kolom wajib hilang
        $bad = $good;
        unset($bad['data']['students'][0]['full_name']);
        $this->actingAs($a)->post('/backups/restore', [
            'backup_file' => UploadedFile::fake()->createWithContent('backup.json', json_encode($bad)),
            'confirm_restore' => '1',
        ])->assertSessionHasErrors('backup_file');

        // Tipe data berbahaya (array di kolom string)
        $bad = $good;
        $bad['data']['classes'][0]['name'] = ['x' => 'y'];
        $this->actingAs($a)->post('/backups/restore', [
            'backup_file' => UploadedFile::fake()->createWithContent('backup.json', json_encode($bad)),
            'confirm_restore' => '1',
        ])->assertSessionHasErrors('backup_file');

        // Data tidak berubah & tidak ada safety checkpoint (restore tidak pernah dijalankan)
        $this->assertSame($before, Student::ownedBy($a->id)->count());
        $this->assertCount(0, Storage::disk('local')->files("safety_backups/user_{$a->id}"));
    }

    public function test_restore_cannot_import_foreign_user_ids_and_stays_scoped_to_current_teacher(): void
    {
        Storage::fake('local');
        [$a, $b] = $this->twoTeachers();

        $payload = json_decode($this->actingAs($a)->get('/backups/download')->getContent(), true);
        // Penyerang menyisipkan user_id korban pada baris backup — harus diabaikan (dipetakan ulang ke pemulih)
        foreach ($payload['data']['students'] as &$row) {
            $row['user_id'] = $a->id;
        }
        unset($row);

        $this->actingAs($b)->post('/backups/restore', [
            'backup_file' => UploadedFile::fake()->createWithContent('backup.json', json_encode($payload)),
            'confirm_restore' => '1',
        ])->assertRedirect('/backups');

        // Data guru A tetap milik A; guru B memiliki salinan sendiri
        $this->assertSame(5, Student::ownedBy($a->id)->count());
        $this->assertSame(5, Student::ownedBy($b->id)->count());
        $this->assertSame(0, Student::where('user_id', $a->id)->whereIn('id', Student::ownedBy($b->id)->pluck('id'))->count());
    }

    public function test_trash_restore_blocks_orphans_and_duplicate_codes(): void
    {
        [$a] = $this->twoTeachers();
        $class = Classroom::ownedBy($a->id)->firstOrFail();
        $student = Student::ownedBy($a->id)->firstOrFail();

        // Hapus siswa lalu kelasnya -> siswa tidak boleh dipulihkan sebelum kelas dipulihkan
        $student->delete();
        $class->delete();
        $this->actingAs($a)->post("/trash/student/{$student->id}/restore")->assertSessionHasErrors('restore');
        $this->assertSoftDeleted('students', ['id' => $student->id]);

        $this->actingAs($a)->post("/trash/class/{$class->id}/restore")->assertRedirect('/trash');

        // Kode duplikat: buat siswa aktif baru dengan kode yang sama
        Student::create([
            'user_id' => $a->id,
            'class_id' => $class->id,
            'student_code' => $student->student_code,
            'full_name' => 'Pengganti',
            'status' => 'active',
        ]);
        $this->actingAs($a)->post("/trash/student/{$student->id}/restore")->assertSessionHasErrors('restore');
        $this->assertSoftDeleted('students', ['id' => $student->id]);
    }

    public function test_security_headers_and_no_store_cache_for_authenticated_pages(): void
    {
        [$a] = $this->twoTeachers();

        $response = $this->actingAs($a)->get('/dashboard');
        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_draft_key_is_scoped_by_user_class_and_subject_in_view(): void
    {
        [$a] = $this->twoTeachers();
        $class = Classroom::ownedBy($a->id)->firstOrFail();
        $subject = Subject::ownedBy($a->id)->firstOrFail();

        $html = $this->actingAs($a)->get("/grades?class_id={$class->id}&subject_id={$subject->id}")->getContent();

        $this->assertStringContainsString("const userId = {$a->id};", $html);
        $this->assertStringContainsString("const classId = {$class->id};", $html);
        $this->assertStringContainsString("const subjectId = {$subject->id};", $html);
        $this->assertStringContainsString('draft_scores_${userId}_${classId}_${subjectId}', $html);
    }
}
