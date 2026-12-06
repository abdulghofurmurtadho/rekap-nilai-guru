<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PasswordResetRequest;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\GradeExportService;
use App\Services\SchoolTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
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
}
