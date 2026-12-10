<?php

namespace Tests\Feature;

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

        $response = $this->actingAs($teacher)->get(route('dashboard'));
        $response->assertOk();

        $html = (string) $response->getContent();

        // 1. Collapsible controls, mobile drawer, floating rail tooltip, and theme toggle exist without inline JS
        $response->assertSee('id="app-sidebar"', false);
        $response->assertSee('id="sidebar-collapse-btn"', false);
        $response->assertSee('id="sidebar-rail-tooltip"', false);
        $response->assertSee('id="sidebar-open-btn"', false);
        $response->assertSee('id="sidebar-backdrop"', false);
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee('sidebar-nav-item-active', false);
        $this->assertDoesNotMatchRegularExpression(
            '/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i',
            $html
        );

        // 2. XSS escaping on user name & safe HTTPS Google avatar rendering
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
