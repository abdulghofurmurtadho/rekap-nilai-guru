<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use BelongsToUser;

    public const ACTION_LABELS = [
        'LOGIN' => 'Masuk',
        'LOGIN_GOOGLE' => 'Masuk via Google',
        'LOGOUT' => 'Keluar',
        'REGISTER' => 'Daftar Akun',
        'REGISTER_GOOGLE' => 'Daftar via Google',
        'UPDATE_PROFILE' => 'Ubah Profil',
        'UPDATE_PASSWORD' => 'Ubah Kata Sandi',
        'REDEEM_VOUCHER' => 'Tukar Voucher VIP',
        'CREATE_ACADEMIC_YEAR' => 'Tambah Tahun Ajaran',
        'UPDATE_ACADEMIC_YEAR' => 'Ubah Tahun Ajaran',
        'ACTIVATE_ACADEMIC_YEAR' => 'Aktifkan Tahun Ajaran',
        'DELETE_ACADEMIC_YEAR' => 'Hapus Tahun Ajaran',
        'RESTORE_ACADEMIC_YEAR' => 'Pulihkan Tahun Ajaran',
        'CREATE_CLASS' => 'Tambah Kelas',
        'UPDATE_CLASS' => 'Ubah Kelas',
        'DELETE_CLASS' => 'Hapus Kelas',
        'RESTORE_CLASS' => 'Pulihkan Kelas',
        'CREATE_SUBJECT' => 'Tambah Mapel',
        'UPDATE_SUBJECT' => 'Ubah Mapel',
        'DELETE_SUBJECT' => 'Hapus Mapel',
        'RESTORE_SUBJECT' => 'Pulihkan Mapel',
        'CREATE_STUDENT' => 'Tambah Siswa',
        'UPDATE_STUDENT' => 'Ubah Siswa',
        'DELETE_STUDENT' => 'Hapus Siswa',
        'RESTORE_STUDENT' => 'Pulihkan Siswa',
        'COPY_STUDENTS' => 'Salin Siswa',
        'IMPORT_STUDENTS' => 'Impor Siswa',
        'UPDATE_COMPONENTS' => 'Simpan Bobot',
        'COPY_COMPONENTS' => 'Salin Bobot',
        'UPDATE_SCORE' => 'Simpan Nilai',
        'UPDATE_REMEDIAL' => 'Simpan Remedial',
        'EXPORT_EXCEL' => 'Unduh Excel',
        'EXPORT_CSV' => 'Unduh CSV',
        'PRINT_REPORT' => 'Cetak Laporan',
        'CREATE_SCHOOL_TEMPLATE' => 'Simpan Format Sekolah',
        'UPDATE_SCHOOL_TEMPLATE' => 'Ubah Format Sekolah',
        'DELETE_SCHOOL_TEMPLATE' => 'Hapus Format Sekolah',
        'EXPORT_SCHOOL_TEMPLATE' => 'Unduh Format Sekolah',
        'BACKUP_DATA' => 'Unduh Cadangan',
        'RESTORE_BACKUP' => 'Pulihkan Cadangan',
        'ADMIN_CREATE_TEACHER' => 'Tambah Akun Guru',
        'ADMIN_RESET_TEACHER_PASSWORD' => 'Reset Sandi Guru',
        'ADMIN_TOGGLE_TEACHER_STATUS' => 'Ubah Status Guru',
        'ADMIN_UPDATE_TEACHER_VIP' => 'Ubah Status VIP',
        'ADMIN_TOGGLE_VIP_MODE' => 'Atur Mode VIP',
        'ADMIN_TOGGLE_PUBLIC_REGISTRATION' => 'Atur Pendaftaran',
        'ADMIN_CREATE_VOUCHER' => 'Buat Voucher',
        'ADMIN_DELETE_VOUCHER' => 'Hapus Voucher',
        'ADMIN_RESOLVE_PASSWORD_RESET_TICKET' => 'Selesaikan Reset Sandi',
        'ADMIN_REJECT_PASSWORD_RESET_TICKET' => 'Tolak Reset Sandi',
    ];

    public const ENTITY_LABELS = [
        'User' => 'Profil & Akun',
        'Classroom' => 'Kelas',
        'Subject' => 'Mata Pelajaran',
        'Student' => 'Siswa',
        'AcademicYear' => 'Tahun Ajaran',
        'AssessmentComponent' => 'Bobot Penilaian',
        'StudentScore' => 'Nilai Siswa',
        'GradeSummary' => 'Rekap Nilai',
        'SchoolExcelTemplate' => 'Format Sekolah',
        'VoucherCode' => 'Kode Voucher',
        'SystemSetting' => 'Pengaturan',
        'PasswordResetRequest' => 'Tiket Sandi',
    ];

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'summary_text',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public static function actionLabelFor(?string $action): string
    {
        $code = trim((string) $action);
        if ($code === '') {
            return '-';
        }

        if (isset(self::ACTION_LABELS[$code])) {
            return self::ACTION_LABELS[$code];
        }

        return ucwords(strtolower(str_replace('_', ' ', $code)));
    }

    public function actionLabel(): string
    {
        return self::actionLabelFor($this->action);
    }

    public static function entityLabelFor(?string $entityType): string
    {
        $type = trim((string) $entityType);
        if ($type === '') {
            return '-';
        }

        return self::ENTITY_LABELS[$type] ?? $type;
    }

    public function entityLabel(): string
    {
        return self::entityLabelFor($this->entity_type);
    }
}
