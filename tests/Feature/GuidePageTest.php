<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuidePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_panduan(): void
    {
        $this->get('/panduan')->assertRedirect('/login');
    }

    public function test_authenticated_teacher_can_view_panduan_and_dashboard_banner(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::where('email', 'guru@sekolah.sch.id')->firstOrFail();

        $this->actingAs($teacher)->get('/dashboard')
            ->assertOk()
            ->assertSee('Lihat Panduan Langkah demi Langkah');

        $this->actingAs($teacher)->get('/panduan')
            ->assertOk()
            ->assertSee('Panduan Penggunaan RekapNilai Guru')
            ->assertSee('Atur Profil Sekolah')
            ->assertSee('Cek Tahun Ajaran Aktif')
            ->assertSee('Buat Mata Pelajaran, Batas KKM, dan Atur Bobot Penilaian')
            ->assertSee('Mengisi Nilai Siswa di Tabel Spreadsheet')
            ->assertSee('Unduh File Excel (.xlsx) atau Cetak Laporan Siap Tanda Tangan')
            ->assertSee('Menjaga Keamanan Data')
            ->assertSee('Tanya Jawab &amp; Solusi Cepat', false);
    }
}
