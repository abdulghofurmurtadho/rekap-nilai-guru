<?php

use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\Admin\PasswordResetTicketController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\AssessmentComponentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetRequestController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolTemplateController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\VoucherRedemptionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    $user = Auth::user();
    if ($user && $user->isAdmin()) {
        return redirect()->route('admin.users.index');
    }

    return redirect()->route('dashboard');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');

    Route::get('/forgot-password', [PasswordResetRequestController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetRequestController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.request.store');

    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:15,1')
        ->name('auth.google');

    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:10,1')
        ->name('auth.google.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

// Rute Panel Administrator Sistem (Khusus role = 'admin')
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
    Route::get('/password-requests', [PasswordResetTicketController::class, 'index'])->name('password-requests.index');

    Route::middleware('throttle:30,1')->group(function (): void {
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');
        Route::post('/users/{user}/vip', [UserManagementController::class, 'updateVip'])->name('users.update-vip');
        Route::post('/settings/toggle-vip-mode', [UserManagementController::class, 'toggleVipMode'])->name('settings.toggle-vip-mode');
        Route::post('/settings/toggle-public-registration', [UserManagementController::class, 'togglePublicRegistration'])->name('settings.toggle-public-registration');

        Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
        Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');

        Route::post('/password-requests/{ticket}/resolve', [PasswordResetTicketController::class, 'resolve'])->name('password-requests.resolve');
        Route::post('/password-requests/{ticket}/reject', [PasswordResetTicketController::class, 'reject'])->name('password-requests.reject');
    });
});

// Rute Aplikasi Guru (Khusus role = 'teacher', Admin otomatis diarahkan ke /admin/users)
Route::middleware(['auth', 'teacher'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:5,1')
        ->name('profile.password.update');

    // Penukaran Kode Voucher VIP oleh Guru
    Route::post('/subscription/redeem', [VoucherRedemptionController::class, 'redeem'])
        ->middleware('throttle:5,1')
        ->name('subscription.redeem');

    // Data Master: Tahun Ajaran & Semester
    Route::get('/academic-years', [AcademicYearController::class, 'index'])->name('academic-years.index');
    Route::post('/academic-years', [AcademicYearController::class, 'store'])->name('academic-years.store');
    Route::put('/academic-years/{academicYear}', [AcademicYearController::class, 'update'])->name('academic-years.update');
    Route::post('/academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate'])->name('academic-years.activate');
    Route::delete('/academic-years/{academicYear}', [AcademicYearController::class, 'destroy'])->name('academic-years.destroy');

    // Data Master: Kelas / Rombel
    Route::get('/classes', [ClassroomController::class, 'index'])->name('classes.index');
    Route::post('/classes', [ClassroomController::class, 'store'])->name('classes.store');
    Route::put('/classes/{classroom}', [ClassroomController::class, 'update'])->name('classes.update');
    Route::delete('/classes/{classroom}', [ClassroomController::class, 'destroy'])->name('classes.destroy');

    // Data Master: Mata Pelajaran
    Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
    Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
    Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
    Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

    // Import Siswa Excel/CSV (taruh sebelum /students/{student})
    Route::get('/students/import', [StudentImportController::class, 'index'])->name('students.import.index');
    Route::get('/students/import/template', [StudentImportController::class, 'downloadTemplate'])->name('students.import.template');
    Route::post('/students/import/preview', [StudentImportController::class, 'preview'])->name('students.import.preview');
    Route::post('/students/import/confirm', [StudentImportController::class, 'confirm'])->name('students.import.confirm');
    Route::post('/students/import/cancel', [StudentImportController::class, 'cancel'])->name('students.import.cancel');

    // Data Master: Siswa
    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::post('/students', [StudentController::class, 'store'])->name('students.store');
    Route::post('/students/copy', [StudentController::class, 'copyFromClass'])->name('students.copy');
    Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
    Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

    // Tong Sampah (Arsip Soft Delete)
    Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
    Route::post('/trash/{type}/{id}/restore', [TrashController::class, 'restore'])->name('trash.restore');

    // Modul Penilaian: Komponen Bobot & Matriks Input Nilai
    Route::get('/components', [AssessmentComponentController::class, 'index'])->name('components.index');
    Route::post('/components/batch', [AssessmentComponentController::class, 'saveBatch'])->name('components.save-batch');
    Route::post('/components/copy', [AssessmentComponentController::class, 'copyFrom'])->name('components.copy');

    Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
    Route::post('/grades/save', [GradeController::class, 'saveScores'])->name('grades.save');
    Route::post('/grades/remedial', [GradeController::class, 'saveRemedial'])->name('grades.remedial.save');

    // Modul Pelaporan: Export Excel/CSV & Print View (A4/F4)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
    Route::get('/reports/print', [ReportController::class, 'printView'])->name('reports.print');

    // Custom Template Format Sekolah (.xlsx)
    Route::get('/school-templates', [SchoolTemplateController::class, 'index'])->name('school-templates.index');
    Route::post('/school-templates', [SchoolTemplateController::class, 'store'])->name('school-templates.store');
    Route::get('/school-templates/export', [SchoolTemplateController::class, 'export'])->name('school-templates.export');
    Route::put('/school-templates/{schoolTemplate}', [SchoolTemplateController::class, 'update'])->name('school-templates.update');
    Route::delete('/school-templates/{schoolTemplate}', [SchoolTemplateController::class, 'destroy'])->name('school-templates.destroy');
    Route::get('/school-templates/{schoolTemplate}/download', [SchoolTemplateController::class, 'downloadOriginal'])->name('school-templates.download');

    // Backup & Restore Mandiri
    Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
    Route::get('/backups/download', [BackupController::class, 'download'])->name('backups.download');
    Route::post('/backups/restore', [BackupController::class, 'restore'])->name('backups.restore');
    Route::get('/backups/safety/{filename}', [BackupController::class, 'downloadSafety'])->name('backups.safety.download');

    // Riwayat Aktivitas (Audit Log)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // Panduan Penggunaan untuk Guru
    Route::view('/panduan', 'guide.index')->name('guide.index');
});
