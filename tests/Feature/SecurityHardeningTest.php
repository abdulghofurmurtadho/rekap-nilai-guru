<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PasswordResetRequest;
use App\Models\SchoolExcelTemplate;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\VoucherCode;
use App\Services\GradeExportService;
use App\Services\SchoolTemplateService;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoTutorialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_zip_bomb_preflight_rejects_oversized_uncompressed_xlsx_archive(): void
    {
        $tempZip = tempnam(sys_get_temp_dir(), 'zipbomb_').'.xlsx';
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tempZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);

        // Highly compressible 2 MB payload of zeros (tiny compressed file, > 1 MB uncompressed limit)
        $zip->addFromString('xl/worksheets/sheet1.xml', str_repeat('0', 2 * 1024 * 1024));
        $zip->close();

        try {
            $this->expectException(ValidationException::class);
            SchoolTemplateService::assertSafeZipArchive($tempZip, 1024 * 1024, 500);
        } finally {
            @unlink($tempZip);
        }
    }

    public function test_grade_export_neutralizes_plus_minus_at_and_equals_formula_injection_in_xlsx_and_csv(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'school_name' => '+CMD|\' /C calc\'!A0',
        ]);

        $year = AcademicYear::create([
            'user_id' => $teacher->id,
            'year_label' => '=2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $classroom = Classroom::create([
            'user_id' => $teacher->id,
            'academic_year_id' => $year->id,
            'name' => 'VII-A',
        ]);

        $subject = Subject::create([
            'user_id' => $teacher->id,
            'name' => 'Matematika',
            'kkm' => 75,
            'rounding_mode' => 'decimal_2',
        ]);

        Student::create([
            'user_id' => $teacher->id,
            'class_id' => $classroom->id,
            'student_code' => '00101',
            'full_name' => '@SUM(1+1)*cmd',
            'gender' => 'L',
            'status' => 'active',
        ]);

        Student::create([
            'user_id' => $teacher->id,
            'class_id' => $classroom->id,
            'student_code' => '00102',
            'full_name' => '-1+1+cmd',
            'gender' => 'P',
            'status' => 'active',
        ]);

        /** @var GradeExportService $exportService */
        $exportService = app(GradeExportService::class);

        // 1. Verify CSV neutralizes year_label (=2026/2027) and student names
        $csv = $exportService->exportCsv($teacher, $classroom, $subject);
        $this->assertStringContainsString("'=2026/2027", $csv);
        $this->assertStringContainsString("'@SUM(1+1)*cmd", $csv);
        $this->assertStringContainsString("'-1+1+cmd", $csv);

        // 2. Verify XLSX neutralizes +, -, @, = as TYPE_STRING prefixed with apostrophe
        $xlsxContent = $exportService->exportXlsx($teacher, $classroom, $subject);
        $tempOut = tempnam(sys_get_temp_dir(), 'sec_xlsx_').'.xlsx';
        file_put_contents($tempOut, $xlsxContent);

        try {
            $spreadsheet = IOFactory::load($tempOut);
            $sheet = $spreadsheet->getActiveSheet();

            $foundAt = false;
            $foundMinus = false;
            foreach ($sheet->getCoordinates() as $coord) {
                $cell = $sheet->getCell($coord);
                $val = (string) $cell->getValue();
                $this->assertNotSame(DataType::TYPE_FORMULA, $cell->getDataType());

                if ($val === "'@SUM(1+1)*cmd") {
                    $foundAt = true;
                }
                if ($val === "'-1+1+cmd") {
                    $foundMinus = true;
                }
            }

            $this->assertTrue($foundAt, 'Student name starting with @ must be neutralized with apostrophe.');
            $this->assertTrue($foundMinus, 'Student name starting with - must be neutralized with apostrophe.');
            $spreadsheet->disconnectWorksheets();
        } finally {
            @unlink($tempOut);
        }
    }

    public function test_voucher_redemption_endpoint_enforces_rate_limiting(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($teacher)
                ->from(route('profile.edit'))
                ->post(route('subscription.redeem'), ['code' => "INVALID-{$i}"])
                ->assertStatus(302);
        }

        // 6th attempt within 1 minute must be throttled with 429
        $this->actingAs($teacher)
            ->post(route('subscription.redeem'), ['code' => 'INVALID-6'])
            ->assertStatus(429);
    }

    public function test_admin_password_reset_and_deactivation_invalidate_active_teacher_sessions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
            'remember_token' => 'old_remember_token_value',
        ]);

        // Seed an active session row for the teacher
        DB::table('sessions')->insert([
            'id' => 'teacher_active_session_1',
            'user_id' => $teacher->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'test',
            'last_activity' => time(),
        ]);

        $ticket = PasswordResetRequest::create([
            'user_id' => $teacher->id,
            'email' => $teacher->email,
            'full_name' => $teacher->name,
            'whatsapp_number' => '081234567890',
            'verification_answer' => 'SMP 1',
            'is_verified_match' => true,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.password-requests.resolve', $ticket->id), [
                'new_password' => 'NewSecurePass2026!',
            ])
            ->assertRedirect(route('admin.password-requests.index'));

        $teacher->refresh();
        $this->assertNotSame('old_remember_token_value', $teacher->remember_token);
        $this->assertTrue(Hash::check('NewSecurePass2026!', $teacher->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'teacher_active_session_1']);
    }

    public function test_user_model_fillable_blocks_mass_assignment_of_privilege_attributes(): void
    {
        $user = new User();
        $user->fill([
            'name' => 'Guru Biasa',
            'email' => 'guru.biasa@sekolah.sch.id',
            'role' => 'admin',
            'is_active' => false,
            'is_vip_lifetime' => true,
            'vip_expires_at' => now()->addYears(10),
        ]);

        $this->assertSame('Guru Biasa', $user->name);
        $this->assertNull($user->role);
        $this->assertNull($user->is_active);
        $this->assertNull($user->is_vip_lifetime);
        $this->assertNull($user->vip_expires_at);
    }

    public function test_print_view_has_no_inline_onclick_and_https_requests_include_hsts_header(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $year = AcademicYear::create([
            'user_id' => $teacher->id,
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $classroom = Classroom::create([
            'user_id' => $teacher->id,
            'academic_year_id' => $year->id,
            'name' => 'VII-A',
        ]);
        $subject = Subject::create([
            'user_id' => $teacher->id,
            'name' => 'IPA',
            'kkm' => 75,
            'rounding_mode' => 'decimal_2',
        ]);

        $printResponse = $this->actingAs($teacher)->get(
            route('reports.print', ['class_id' => $classroom->id, 'subject_id' => $subject->id]),
            ['HTTPS' => 'on']
        );

        $printResponse->assertOk();
        $printResponse->assertSee('data-print-page', false);
        $this->assertDoesNotMatchRegularExpression('/\bonclick\s*=/i', (string) $printResponse->getContent());

        // Verify HSTS header when request is HTTPS
        $httpsResponse = $this->actingAs($teacher)->get('https://localhost/dashboard');
        $httpsResponse->assertOk();
        $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_authenticated_users_are_redirected_from_guest_pages_and_protected_pages_enforce_anti_bfcache(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        // 1. Authenticated teacher visiting guest routes is redirected to /dashboard
        foreach (['/login', '/register', '/forgot-password', '/'] as $guestUri) {
            $this->actingAs($teacher)
                ->get($guestUri)
                ->assertRedirect(route('dashboard'));
        }

        // 2. Authenticated admin visiting guest routes is redirected directly to /admin/users
        foreach (['/login', '/register', '/forgot-password', '/'] as $guestUri) {
            $this->actingAs($admin)
                ->get($guestUri)
                ->assertRedirect(route('admin.users.index'));
        }

        // 3. Authenticated pages include data-auth="true" and strict anti-cache headers
        $dashboardResponse = $this->actingAs($teacher)->get(route('dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('data-auth="true"', false);
        $dashboardResponse->assertHeader('Pragma', 'no-cache');

        $cacheControl = (string) $dashboardResponse->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);

        $adminResponse = $this->actingAs($admin)->get(route('admin.users.index'));
        $adminResponse->assertOk();
        $adminResponse->assertSee('data-auth="true"', false);
        $adminResponse->assertHeader('Pragma', 'no-cache');
        $this->assertStringContainsString('no-store', (string) $adminResponse->headers->get('Cache-Control'));
    }

    public function test_admin_seeder_rejects_weak_passwords_and_does_not_seed_hardcoded_vouchers(): void
    {
        $this->seed(AdminSeeder::class);

        // No hardcoded VIP vouchers may ever be seeded automatically
        $this->assertSame(0, VoucherCode::count());

        // Weak default admin passwords must be rejected
        config(['app.admin.password' => 'admin123']);
        $this->expectException(RuntimeException::class);
        $this->seed(AdminSeeder::class);
    }

    public function test_demo_tutorial_seeder_creates_regular_teacher_only_and_is_locked_in_production_without_flag(): void
    {
        $this->seed(DemoTutorialSeeder::class);

        $demoUser = User::where('email', 'demo@rekapnilai.sch.id')->firstOrFail();
        $this->assertSame('teacher', $demoUser->role);
        $this->assertFalse($demoUser->isAdmin());
        $this->assertFalse((bool) $demoUser->is_vip_lifetime);
        $this->assertNull($demoUser->vip_expires_at);

        // In production environment, DemoTutorialSeeder must refuse to run (even with --force) unless APP_SEED_DEMO=true
        $originalEnv = $this->app['env'];
        try {
            $this->app->instance('env', 'production');
            config(['app.demo.seed_enabled' => false]);

            // DatabaseSeeder also skips dummy teacher in production
            $this->artisan('db:seed', [
                '--class' => DatabaseSeeder::class,
                '--force' => true,
            ])->assertSuccessful()->run();
            $this->assertDatabaseMissing('users', ['email' => 'guru@sekolah.sch.id']);

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('DemoTutorialSeeder dikunci pada lingkungan produksi kecuali APP_SEED_DEMO=true.');
            $this->artisan('db:seed', [
                '--class' => DemoTutorialSeeder::class,
                '--force' => true,
            ])->run();
        } finally {
            $this->app->offsetUnset(\Illuminate\Console\OutputStyle::class);
            $this->app->instance('env', $originalEnv);
        }
    }

    public function test_non_admin_teacher_is_blocked_with_403_from_all_admin_vip_and_voucher_endpoints(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $otherTeacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $voucher = VoucherCode::create([
            'code' => 'TEST-ADMIN-ONLY',
            'label' => 'Test Voucher',
            'duration_days' => 30,
            'is_lifetime' => false,
            'max_uses' => 5,
            'used_count' => 0,
        ]);

        $this->actingAs($teacher)->get(route('admin.vouchers.index'))->assertStatus(403);
        $this->actingAs($teacher)->post(route('admin.vouchers.store'), [
            'code' => 'HACK-VIP',
            'label' => 'Hack',
            'package_type' => 'lifetime',
            'max_uses' => 10,
        ])->assertStatus(403);
        $this->actingAs($teacher)->delete(route('admin.vouchers.destroy', $voucher->id))->assertStatus(403);
        $this->actingAs($teacher)->post(route('admin.users.update-vip', $otherTeacher->id), [
            'vip_action' => 'lifetime',
        ])->assertStatus(403);
        $this->actingAs($teacher)->put(route('admin.users.reset-password', $otherTeacher->id), [
            'password' => 'HackedPass123',
            'password_confirmation' => 'HackedPass123',
        ])->assertStatus(403);
        $this->actingAs($teacher)->post(route('admin.users.toggle-active', $otherTeacher->id))->assertStatus(403);
        $this->actingAs($teacher)->post(route('admin.settings.toggle-vip-mode'))->assertStatus(403);
        $this->actingAs($teacher)->post(route('admin.settings.toggle-public-registration'))->assertStatus(403);

        $otherTeacher->refresh();
        $this->assertFalse($otherTeacher->isVip());
        $this->assertDatabaseHas('voucher_codes', ['id' => $voucher->id]);
    }

    public function test_voucher_cannot_be_redeemed_twice_by_same_teacher_and_password_requires_letters_and_numbers(): void
    {
        SystemSetting::setVipModeEnabled(true);

        $teacherA = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $teacherB = User::factory()->create(['role' => 'teacher', 'is_active' => true]);

        $voucher = VoucherCode::create([
            'code' => 'SEKOLAH-30D',
            'label' => 'Voucher Sekolah Multi-Guru',
            'duration_days' => 30,
            'is_lifetime' => false,
            'max_uses' => 10,
            'used_count' => 0,
        ]);

        // First claim by Teacher A succeeds
        $this->actingAs($teacherA)
            ->from(route('profile.edit'))
            ->post(route('subscription.redeem'), ['code' => 'SEKOLAH-30D'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        // Duplicate claim of the exact same voucher by Teacher A is rejected
        $this->actingAs($teacherA)
            ->from(route('profile.edit'))
            ->post(route('subscription.redeem'), ['code' => 'SEKOLAH-30D'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('code');

        $voucher->refresh();
        $this->assertSame(1, $voucher->used_count);

        // Teacher B can still claim the multi-use voucher normally
        $this->actingAs($teacherB)
            ->from(route('profile.edit'))
            ->post(route('subscription.redeem'), ['code' => 'SEKOLAH-30D'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $voucher->refresh();
        $this->assertSame(2, $voucher->used_count);

        // Registration rejects letter-only or number-only passwords
        auth()->logout();
        $this->from('/register')->post('/register', [
            'name' => 'Guru Huruf Saja',
            'email' => 'huruf.saja@sekolah.sch.id',
            'password' => 'abcdefghij',
            'password_confirmation' => 'abcdefghij',
        ])->assertSessionHasErrors('password');

        $this->from('/register')->post('/register', [
            'name' => 'Guru Angka Saja',
            'email' => 'angka.saja@sekolah.sch.id',
            'password' => '1234567890',
            'password_confirmation' => '1234567890',
        ])->assertSessionHasErrors('password');
    }

    public function test_null_owned_by_scope_fails_closed_and_cross_tenant_template_export_returns_404(): void
    {
        $victim = User::factory()->create(['role' => 'teacher', 'is_vip_lifetime' => true]);
        $attacker = User::factory()->create(['role' => 'teacher', 'is_vip_lifetime' => true]);

        $victimYear = AcademicYear::create([
            'user_id' => $victim->id,
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $victimClass = Classroom::create([
            'user_id' => $victim->id,
            'academic_year_id' => $victimYear->id,
            'name' => '9A',
        ]);
        $victimSubject = Subject::create([
            'user_id' => $victim->id,
            'name' => 'Matematika',
            'kkm' => 75,
            'rounding_mode' => 'decimal_2',
        ]);
        Student::create([
            'user_id' => $victim->id,
            'class_id' => $victimClass->id,
            'student_code' => '9001',
            'full_name' => 'Siswa Rahasia',
            'status' => 'active',
        ]);

        // Unauthenticated ownedBy(null) must fail closed (0 rows)
        auth()->logout();
        $this->assertSame(0, Student::ownedBy(null)->count());

        $attackerTemplate = SchoolExcelTemplate::create([
            'user_id' => $attacker->id,
            'name' => 'Template Penyerang',
            'file_path' => "school_templates/{$attacker->id}/dummy.xlsx",
            'original_filename' => 'dummy.xlsx',
            'start_row' => 10,
            'sample_row_count' => 1,
            'header_mapping' => [],
            'column_mapping' => ['student_name' => 'C'],
        ]);

        // Attacker combining their own template_id with victim's class_id/subject_id must receive 404
        $this->actingAs($attacker)
            ->get(route('school-templates.export', [
                'template_id' => $attackerTemplate->id,
                'class_id' => $victimClass->id,
                'subject_id' => $victimSubject->id,
            ]))
            ->assertNotFound();
    }
}
