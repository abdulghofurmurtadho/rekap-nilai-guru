<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\SchoolExcelTemplate;
use App\Models\Subject;
use App\Models\User;
use App\Models\VoucherCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class VipVoucherTest extends TestCase
{
    use RefreshDatabase;

    private function createSimpleSampleXlsx(): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A10', 'No');
        $sheet->setCellValue('B10', 'NIS');
        $sheet->setCellValue('C10', 'Nama Siswa');
        $sheet->setCellValue('D10', 'L/P');
        $sheet->setCellValue('E10', 'Tugas');
        $sheet->setCellValue('F10', 'Nilai Akhir');

        $tempPath = tempnam(sys_get_temp_dir(), 'vip_tpl_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $tempPath,
            'contoh_rekap.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_admin_can_grant_lifetime_vip_or_30_days_vip_directly_to_teacher(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_vip_lifetime' => false,
            'vip_expires_at' => null,
        ]);

        $this->assertFalse($teacher->isVip());
        $this->assertSame('Akun Reguler (Gratis)', $teacher->vipStatusLabel());

        // 1. Grant 30 Days VIP
        $this->actingAs($admin)
            ->post(route('admin.users.update-vip', $teacher->id), ['vip_action' => 'add_30_days'])
            ->assertRedirect(route('admin.users.index'));

        $teacher->refresh();
        $this->assertTrue($teacher->isVip());
        $this->assertFalse($teacher->is_vip_lifetime);
        $this->assertNotNull($teacher->vip_expires_at);
        $this->assertStringContainsString('VIP Aktif', $teacher->vipStatusLabel());

        // 2. Grant Lifetime VIP (e.g. for Ibu / special account)
        $this->actingAs($admin)
            ->post(route('admin.users.update-vip', $teacher->id), ['vip_action' => 'lifetime'])
            ->assertRedirect(route('admin.users.index'));

        $teacher->refresh();
        $this->assertTrue($teacher->isVip());
        $this->assertTrue($teacher->is_vip_lifetime);
        $this->assertSame('VIP Selamanya', $teacher->vipStatusLabel());

        // 3. Revoke VIP
        $this->actingAs($admin)
            ->post(route('admin.users.update-vip', $teacher->id), ['vip_action' => 'revoke'])
            ->assertRedirect(route('admin.users.index'));

        $teacher->refresh();
        $this->assertFalse($teacher->isVip());
    }

    public function test_admin_can_create_voucher_and_teacher_can_redeem_with_quota_enforcement(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher1 = User::factory()->create(['role' => 'teacher']);
        $teacher2 = User::factory()->create(['role' => 'teacher']);

        // Admin creates a voucher with max_uses = 1
        $this->actingAs($admin)->post(route('admin.vouchers.store'), [
            'code' => 'VIP-SPESIAL-1X',
            'label' => 'Voucher Khusus 1 Guru',
            'package_type' => 'lifetime',
            'max_uses' => 1,
        ])->assertRedirect(route('admin.vouchers.index'));

        $voucher = VoucherCode::where('code', 'VIP-SPESIAL-1X')->firstOrFail();
        $this->assertSame(0, $voucher->used_count);
        $this->assertTrue($voucher->is_lifetime);

        // Teacher 1 redeems the valid voucher
        $this->actingAs($teacher1)
            ->from(route('school-templates.index'))
            ->post(route('subscription.redeem'), ['code' => 'vip-spesial-1x'])
            ->assertRedirect(route('school-templates.index'))
            ->assertSessionHasNoErrors();

        $teacher1->refresh();
        $voucher->refresh();
        $this->assertTrue($teacher1->isVip());
        $this->assertTrue($teacher1->is_vip_lifetime);
        $this->assertSame(1, $voucher->used_count);

        // Teacher 2 tries to redeem the same voucher after quota is exhausted -> rejected
        $this->actingAs($teacher2)
            ->from(route('school-templates.index'))
            ->post(route('subscription.redeem'), ['code' => 'VIP-SPESIAL-1X'])
            ->assertRedirect(route('school-templates.index'))
            ->assertSessionHasErrors('code');

        $teacher2->refresh();
        $this->assertFalse($teacher2->isVip());

        // Invalid voucher code -> rejected
        $this->actingAs($teacher2)
            ->from(route('school-templates.index'))
            ->post(route('subscription.redeem'), ['code' => 'KODE-TIDAK-ADA'])
            ->assertSessionHasErrors('code');
    }

    public function test_free_teacher_cannot_upload_or_export_custom_school_template_while_vip_teacher_can(): void
    {
        Storage::fake('local');

        $freeTeacher = User::factory()->create([
            'role' => 'teacher',
            'is_vip_lifetime' => false,
            'vip_expires_at' => null,
        ]);

        // Free teacher can view the friendly preview & voucher redemption page
        $this->actingAs($freeTeacher)
            ->get(route('school-templates.index'))
            ->assertOk()
            ->assertSee('Tukar Kode Voucher');

        // Free teacher is blocked (403) when trying to upload a custom school template
        $this->actingAs($freeTeacher)
            ->post(route('school-templates.store'), [
                'template_file' => $this->createSimpleSampleXlsx(),
            ])
            ->assertStatus(403);

        // Upgrade teacher to VIP via 30-day voucher
        VoucherCode::create([
            'code' => 'GURU-VIP-30',
            'label' => 'VIP 30 Hari',
            'duration_days' => 30,
            'is_lifetime' => false,
            'max_uses' => 5,
            'used_count' => 0,
        ]);

        $this->actingAs($freeTeacher)
            ->post(route('subscription.redeem'), ['code' => 'GURU-VIP-30']);

        $freeTeacher->refresh();
        $this->assertTrue($freeTeacher->isVip());

        // Now VIP teacher can upload and export custom school template
        $this->actingAs($freeTeacher)
            ->post(route('school-templates.store'), [
                'template_file' => $this->createSimpleSampleXlsx(),
            ])
            ->assertRedirect(route('school-templates.index'));

        $template = SchoolExcelTemplate::where('user_id', $freeTeacher->id)->firstOrFail();

        $year = AcademicYear::create([
            'user_id' => $freeTeacher->id,
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        $classroom = Classroom::create([
            'user_id' => $freeTeacher->id,
            'academic_year_id' => $year->id,
            'name' => 'VII-A',
        ]);
        $subject = Subject::create([
            'user_id' => $freeTeacher->id,
            'name' => 'Matematika',
            'kkm' => 75,
            'rounding_mode' => 'decimal_2',
        ]);

        $this->actingAs($freeTeacher)
            ->get(route('school-templates.export', [
                'template_id' => $template->id,
                'class_id' => $classroom->id,
                'subject_id' => $subject->id,
            ]))
            ->assertOk();
    }
}
