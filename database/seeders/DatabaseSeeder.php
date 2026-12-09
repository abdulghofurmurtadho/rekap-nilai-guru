<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        if (app()->environment('production')) {
            return;
        }

        if (User::where('email', 'guru@sekolah.sch.id')->exists()) {
            return;
        }

        $demoPassword = trim((string) (config('app.demo.password') ?? env('DEMO_TEACHER_PASSWORD', '')));
        if ($demoPassword === '') {
            $demoPassword = Str::random(24);
        }

        $teacher = new User();
        $teacher->forceFill([
            'name' => 'Budi Santoso, S.Pd.',
            'email' => 'guru@sekolah.sch.id',
            'email_verified_at' => now(),
            'password' => Hash::make($demoPassword),
            'role' => 'teacher',
            'is_active' => true,
            'is_vip_lifetime' => false,
            'vip_expires_at' => null,
            'nip_nuptk' => '198504122010011005',
            'school_name' => 'SMP Negeri 1 Nusantara',
            'principal_name' => 'Drs. Hendra Wijaya, M.Pd.',
            'principal_nip' => '197208171998021002',
        ]);
        $teacher->save();

        $academicYear = AcademicYear::create([
            'user_id' => $teacher->id,
            'year_label' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $classroom = Classroom::create([
            'user_id' => $teacher->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'Kelas 7-A',
        ]);

        $subject = Subject::create([
            'user_id' => $teacher->id,
            'name' => 'Matematika',
            'code' => 'MTK',
            'kkm' => 75.00,
            'rounding_mode' => 'decimal_2',
        ]);

        $students = [
            ['student_code' => '00101', 'full_name' => 'Ahmad Fauzi', 'gender' => 'L'],
            ['student_code' => '00102', 'full_name' => 'Citra Lestari', 'gender' => 'P'],
            ['student_code' => '00103', 'full_name' => 'Dimas Pratama', 'gender' => 'L'],
            ['student_code' => '00104', 'full_name' => 'Nadia Putri Rahma', 'gender' => 'P'],
            ['student_code' => '00105', 'full_name' => 'Rizky Ramadhan', 'gender' => 'L'],
        ];

        foreach ($students as $studentData) {
            Student::create([
                'user_id' => $teacher->id,
                'class_id' => $classroom->id,
                'student_code' => $studentData['student_code'],
                'full_name' => $studentData['full_name'],
                'gender' => $studentData['gender'],
                'status' => 'active',
            ]);
        }

        $components = [
            ['name' => 'Tugas Harian', 'weight_percentage' => 30.00, 'sort_order' => 1],
            ['name' => 'UTS', 'weight_percentage' => 30.00, 'sort_order' => 2],
            ['name' => 'UAS', 'weight_percentage' => 40.00, 'sort_order' => 3],
        ];

        foreach ($components as $componentData) {
            AssessmentComponent::create([
                'user_id' => $teacher->id,
                'class_id' => $classroom->id,
                'subject_id' => $subject->id,
                'name' => $componentData['name'],
                'weight_percentage' => $componentData['weight_percentage'],
                'sort_order' => $componentData['sort_order'],
            ]);
        }

        AuditLog::create([
            'user_id' => $teacher->id,
            'action' => 'SYSTEM_SEED',
            'entity_type' => 'User',
            'entity_id' => $teacher->id,
            'summary_text' => 'Inisialisasi data demo: Tahun Ajaran 2026/2027 Ganjil, Kelas 7-A (5 siswa), Mapel Matematika (3 komponen bobot 100%).',
        ]);
    }
}
