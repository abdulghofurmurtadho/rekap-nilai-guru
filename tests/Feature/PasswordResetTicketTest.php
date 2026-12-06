<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_submit_reset_ticket_with_auto_verification_match_and_no_inline_js(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Siti Aminah, S.Pd.',
            'email' => 'siti@sekolah.sch.id',
            'school_name' => 'SMP Negeri 1 Nusantara',
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $year = AcademicYear::create([
            'user_id' => $teacher->id,
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        Classroom::create([
            'user_id' => $teacher->id,
            'academic_year_id' => $year->id,
            'name' => 'VII-A',
        ]);

        $formResponse = $this->get('/forgot-password');
        $formResponse->assertOk();
        $formResponse->assertSee('Ajukan Reset Kata Sandi');
        $this->assertDoesNotMatchRegularExpression(
            '/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i',
            (string) $formResponse->getContent()
        );

        // Submit with matching classroom name ("vii-a")
        $postResponse = $this->post('/forgot-password', [
            'email' => 'siti@sekolah.sch.id',
            'full_name' => 'Siti Aminah',
            'verification_answer' => 'vii-a',
            'whatsapp_number' => '0812-3456-7890',
        ]);

        $postResponse->assertRedirect(route('password.request'));
        $postResponse->assertSessionHas('status');

        $ticket = PasswordResetRequest::where('email', 'siti@sekolah.sch.id')->firstOrFail();
        $this->assertSame($teacher->id, $ticket->user_id);
        $this->assertTrue($ticket->is_verified_match);
        $this->assertSame('pending', $ticket->status);
        $this->assertSame('6281234567890', $ticket->normalizedWhatsappNumber());
    }

    public function test_mismatched_verification_answer_is_flagged_for_manual_check(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Budi Santoso, S.Pd.',
            'email' => 'budi@sekolah.sch.id',
            'school_name' => 'SMP Negeri 1 Nusantara',
            'role' => 'teacher',
        ]);

        $this->post('/forgot-password', [
            'email' => 'budi@sekolah.sch.id',
            'full_name' => 'Budi Santoso',
            'verification_answer' => 'Sekolah Salah XYZ',
            'whatsapp_number' => '+628567890123',
        ])->assertRedirect(route('password.request'));

        $ticket = PasswordResetRequest::where('email', 'budi@sekolah.sch.id')->firstOrFail();
        $this->assertSame($teacher->id, $ticket->user_id);
        $this->assertFalse($ticket->is_verified_match);
        $this->assertSame('pending', $ticket->status);
    }

    public function test_duplicate_pending_request_is_rejected_and_admin_account_cannot_be_reset_publicly(): void
    {
        User::factory()->create([
            'name' => 'Guru Duplikat',
            'email' => 'duplikat@sekolah.sch.id',
            'role' => 'teacher',
        ]);

        User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin.utama@sekolah.sch.id',
            'role' => 'admin',
        ]);

        // First submission succeeds
        $this->post('/forgot-password', [
            'email' => 'duplikat@sekolah.sch.id',
            'full_name' => 'Guru Duplikat',
            'verification_answer' => 'VII-A',
            'whatsapp_number' => '081234567890',
        ])->assertRedirect(route('password.request'));

        // Second submission while still pending is rejected
        $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'duplikat@sekolah.sch.id',
            'full_name' => 'Guru Duplikat',
            'verification_answer' => 'VII-A',
            'whatsapp_number' => '081234567890',
        ])->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('email');

        $this->assertSame(1, PasswordResetRequest::where('email', 'duplikat@sekolah.sch.id')->count());

        // Admin email returns identical generic success response (anti-enumeration) without creating a ticket
        $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'admin.utama@sekolah.sch.id',
            'full_name' => 'Admin Utama',
            'verification_answer' => 'Sekolah',
            'whatsapp_number' => '081234567890',
        ])->assertRedirect(route('password.request'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('password_reset_requests', [
            'email' => 'admin.utama@sekolah.sch.id',
        ]);
    }

    public function test_non_admin_cannot_access_or_process_password_reset_tickets(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $ticket = PasswordResetRequest::create([
            'user_id' => $teacher->id,
            'email' => $teacher->email,
            'full_name' => $teacher->name,
            'whatsapp_number' => '081234567890',
            'verification_answer' => 'SMP 1',
            'is_verified_match' => true,
            'status' => 'pending',
        ]);

        $this->actingAs($teacher)->get(route('admin.password-requests.index'))->assertStatus(403);
        $this->actingAs($teacher)->post(route('admin.password-requests.resolve', $ticket->id), [
            'new_password' => 'hacked12345',
        ])->assertStatus(403);
        $this->actingAs($teacher)->post(route('admin.password-requests.reject', $ticket->id))->assertStatus(403);
    }

    public function test_admin_can_resolve_ticket_change_teacher_password_and_generate_whatsapp_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create([
            'name' => 'Ibu Rahma, S.Pd.',
            'email' => 'rahma@sekolah.sch.id',
            'password' => Hash::make('sandilama123'),
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $ticket = PasswordResetRequest::create([
            'user_id' => $teacher->id,
            'email' => $teacher->email,
            'full_name' => $teacher->name,
            'whatsapp_number' => '0813-9876-5432',
            'verification_answer' => 'SMP Negeri 1',
            'is_verified_match' => true,
            'status' => 'pending',
        ]);

        // Admin views inbox without inline JS
        $inboxResponse = $this->actingAs($admin)->get(route('admin.password-requests.index'));
        $inboxResponse->assertOk();
        $inboxResponse->assertSee('Data Cocok');
        $inboxResponse->assertSee('data-generate-password', false);
        $this->assertDoesNotMatchRegularExpression(
            '/\bon(?:click|submit|change|keyup|keydown|load|error)\s*=/i',
            (string) $inboxResponse->getContent()
        );

        // Admin resolves ticket with a new password
        $resolveResponse = $this->actingAs($admin)->post(route('admin.password-requests.resolve', $ticket->id), [
            'new_password' => 'SandiBaru2026',
        ]);

        $resolveResponse->assertRedirect(route('admin.password-requests.index'));
        $resolveResponse->assertSessionHas('wa_reset_link');

        $waLink = (string) session('wa_reset_link');
        $this->assertStringStartsWith('https://wa.me/6281398765432?text=', $waLink);
        $this->assertStringContainsString(rawurlencode('rahma@sekolah.sch.id'), $waLink);
        $this->assertStringContainsString(rawurlencode('SandiBaru2026'), $waLink);

        $ticket->refresh();
        $teacher->refresh();

        $this->assertSame('completed', $ticket->status);
        $this->assertSame($admin->id, $ticket->resolved_by);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertTrue(Hash::check('SandiBaru2026', $teacher->password));

        // Teacher can now log in with the new password
        auth()->logout();
        $this->post('/login', [
            'email' => 'rahma@sekolah.sch.id',
            'password' => 'SandiBaru2026',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_admin_can_reject_invalid_password_reset_ticket(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $ticket = PasswordResetRequest::create([
            'user_id' => null,
            'email' => 'spammer@example.com',
            'full_name' => 'Akun Palsu',
            'whatsapp_number' => '08999999999',
            'verification_answer' => 'Asal Tebak',
            'is_verified_match' => false,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.password-requests.reject', $ticket->id))
            ->assertRedirect(route('admin.password-requests.index'));

        $ticket->refresh();
        $this->assertSame('rejected', $ticket->status);
        $this->assertSame($admin->id, $ticket->resolved_by);
        $this->assertNotNull($ticket->resolved_at);
    }
}
