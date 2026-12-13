<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_collapsible_sidebar_renders_all_links_escapes_xss_validates_avatar_and_omits_promos(): void
    {
        SystemSetting::setVipModeEnabled(true);

        $teacher = new User();
        $teacher->forceFill([
            'name' => 'Budi <script>alert(1)</script> Santoso',
            'email' => 'budi.sidebar@sekolah.sch.id',
            'avatar' => 'https://lh3.googleusercontent.com/a/budi-photo',
            'role' => 'teacher',
            'is_active' => true,
            'is_vip_lifetime' => false,
        ]);
        $teacher->save();

        $activeYear = AcademicYear::create([
            'user_id' => $teacher->id,
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $classroom = Classroom::create([
            'user_id' => $teacher->id,
            'academic_year_id' => $activeYear->id,
            'name' => '7A',
        ]);

        $subject = Subject::create([
            'user_id' => $teacher->id,
            'name' => 'Matematika',
            'code' => 'MTK',
            'kkm' => 75,
            'rounding_mode' => 'nearest_int',
        ]);

        AuditLog::create([
            'user_id' => $teacher->id,
            'action' => 'UPDATE_SCORE',
            'entity_type' => 'Classroom',
            'entity_id' => $classroom->id,
            'summary_text' => 'Menyimpan 30 nilai Matematika kelas 7A.',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($teacher)->get(route('dashboard'));
        $response->assertOk();

        $html = (string) $response->getContent();

        // 1. Collapsible controls, mobile drawer, floating rail tooltip, active academic year badge, and theme switch exist without inline JS
        $response->assertSee('id="app-sidebar"', false);
        $response->assertSee('id="sidebar-collapse-btn"', false);
        $response->assertSee('id="sidebar-rail-tooltip"', false);
        $response->assertSee('id="sidebar-open-btn"', false);
        $response->assertSee('id="sidebar-backdrop"', false);
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee('role="switch"', false);
        $response->assertSee('w-14 h-7 rounded-full p-1', false);
        $response->assertSee('theme-switch-thumb', false);
        $response->assertSee('translate-x-0 dark:translate-x-7', false);
        $response->assertSee('theme-icon-sun', false);
        $response->assertSee('theme-icon-moon', false);
        $response->assertSee('Tahun Ajaran 2026/2027 (Ganjil)');
        $response->assertSee('Buka Panduan Lengkap');
        $response->assertSee('Simpan Nilai');
        $response->assertSee('Buku Nilai &amp; Rapor Digital', false);
        $this->assertStringNotContainsString('Academic Precision', $html);
        $response->assertSee('sidebar-nav-item-active', false);
        $this->assertDoesNotMatchRegularExpression(
            '/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i',
            $html
        );

        // Verify topbar <header> does NOT duplicate teacher avatar/profile (kept exclusively in sidebar footer)
        if (preg_match('/<header\b.*?<\/header>/s', $html, $headerMatch)) {
            $headerHtml = $headerMatch[0];
            $this->assertStringNotContainsString('budi-photo', $headerHtml);
            $this->assertStringContainsString('Tahun Ajaran 2026/2027 (Ganjil)', $headerHtml);
        }

        // 2. XSS escaping on user name & safe HTTPS Google avatar rendering in sidebar
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $response->assertSee('https://lh3.googleusercontent.com/a/budi-photo', false);

        // 3. No promo cards or "Upgrade to Pro" banners inside the sidebar
        $this->assertStringNotContainsString('Upgrade to Pro', $html);
        if (preg_match('/<aside id="app-sidebar".*?<\/aside>/s', $html, $sidebarMatch)) {
            $sidebarHtml = $sidebarMatch[0];
            $this->assertStringNotContainsString('Akun Reguler (Gratis)', $sidebarHtml);
            $this->assertStringNotContainsString('Upgrade', $sidebarHtml);
        }

        // 4. Unsafe javascript: avatar URL is rejected and falls back to initials badge
        $teacher->forceFill(['avatar' => 'javascript:alert(1)'])->save();
        $unsafeAvatarHtml = (string) $this->actingAs($teacher->fresh())->get(route('dashboard'))->getContent();
        $this->assertStringNotContainsString('javascript:alert(1)', $unsafeAvatarHtml);

        // 5. All teacher navigation destinations remain reachable without broken links
        $teacherRoutes = [
            route('dashboard'),
            route('grades.index'),
            route('reports.index'),
            route('school-templates.index'),
            route('students.index'),
            route('students.import.index'),
            route('classes.index'),
            route('subjects.index'),
            route('components.index'),
            route('academic-years.index'),
            route('profile.edit'),
            route('guide.index'),
            route('audit-logs.index'),
            route('backups.index'),
            route('trash.index'),
        ];

        foreach ($teacherRoutes as $url) {
            $this->assertStringContainsString($url, $html);
            $this->actingAs($teacher)->get($url)->assertOk();
        }

        // 6. Localized rounding mode on Bobot Penilaian, localized Audit Log badges, and custom Indonesian file inputs
        $componentsHtml = (string) $this->actingAs($teacher)->get(route('components.index', [
            'class_id' => $classroom->id,
            'subject_id' => $subject->id,
        ]))->getContent();
        $this->assertStringContainsString('Bilangan Bulat', $componentsHtml);
        $this->assertStringNotContainsString('<strong>nearest_int</strong>', $componentsHtml);

        $auditHtml = (string) $this->actingAs($teacher)->get(route('audit-logs.index'))->getContent();
        $this->assertStringContainsString('Simpan Nilai', $auditHtml);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $teacher->id,
            'action' => 'UPDATE_SCORE',
        ]);

        $teacher->forceFill(['is_vip_lifetime' => true])->save();
        foreach ([route('backups.index'), route('students.import.index'), route('school-templates.index')] as $uploadPageUrl) {
            $uploadHtml = (string) $this->actingAs($teacher->fresh())->get($uploadPageUrl)->getContent();
            $this->assertStringContainsString('data-file-picker', $uploadHtml);
            $this->assertStringContainsString('Pilih File', $uploadHtml);
            $this->assertStringContainsString('Belum ada file dipilih', $uploadHtml);
            $this->assertDoesNotMatchRegularExpression(
                '/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i',
                $uploadHtml
            );
        }

        // 7. Login badge uses teacher-friendly Indonesian wording
        auth()->logout();
        $loginHtml = (string) $this->get(route('login'))->getContent();
        $this->assertStringContainsString('Privasi Data Aman', $loginHtml);
        $this->assertStringNotContainsString('Multi-Tenant Aman', $loginHtml);
    }

    public function test_admin_collapsible_sidebar_renders_admin_menus_without_inline_js_and_blocks_teachers(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin.nav@sekolah.sch.id',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));
        $response->assertOk();

        $html = (string) $response->getContent();
        $response->assertSee('id="app-sidebar"', false);
        $response->assertSee('id="sidebar-collapse-btn"', false);
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee(route('admin.users.index'), false);
        $response->assertSee(route('admin.password-requests.index'), false);
        $response->assertSee(route('admin.vouchers.index'), false);
        $this->assertDoesNotMatchRegularExpression(
            '/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i',
            $html
        );

        // Admin navigation links all respond 200 OK for Admin and 403 Forbidden for Teacher
        foreach ([route('admin.users.index'), route('admin.password-requests.index'), route('admin.vouchers.index')] as $adminUrl) {
            $this->actingAs($admin)->get($adminUrl)->assertOk();
            $this->actingAs($teacher)->get($adminUrl)->assertStatus(403);
        }
    }
}
