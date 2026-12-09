<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\GradeSummary;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\GradeCalculationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoTutorialSeeder extends Seeder
{
    /**
     * Seeder khusus simulasi & tutorial berskala sekolah nyata (Kelas 7A-9B, 186 siswa).
     * Idempoten: aman dijalankan berulang kali tanpa menduplikasi data dan tanpa mengubah DatabaseSeeder utama.
     */
    public function run(): void
    {
        $seedAllowedInProd = filter_var(
            config('app.demo.seed_enabled') ?? env('APP_SEED_DEMO', false),
            FILTER_VALIDATE_BOOLEAN
        );

        if (app()->environment('production') && ! $seedAllowedInProd) {
            throw new \RuntimeException(
                'DemoTutorialSeeder dikunci pada lingkungan produksi kecuali APP_SEED_DEMO=true.'
            );
        }

        /** @var GradeCalculationService $gradeService */
        $gradeService = app(GradeCalculationService::class);

        $configuredDemoPassword = trim((string) (config('app.demo.password') ?? env('DEMO_TEACHER_PASSWORD', '')));

        mt_srand(20261207);

        DB::transaction(function () use ($gradeService, $configuredDemoPassword): void {
            // 1. Buat / Perbarui Akun Guru Demo (Role guru biasa reguler, tanpa hak admin maupun VIP permanen)
            $teacher = User::where('email', 'demo@rekapnilai.sch.id')->first() ?? new User();
            $hashedPassword = $configuredDemoPassword !== ''
                ? Hash::make($configuredDemoPassword)
                : ($teacher->exists ? $teacher->password : Hash::make(Str::random(24)));

            $teacher->forceFill([
                'name' => 'Budi Santoso, S.Pd.',
                'email' => 'demo@rekapnilai.sch.id',
                'email_verified_at' => now(),
                'password' => $hashedPassword,
                'role' => 'teacher',
                'is_active' => true,
                'is_vip_lifetime' => false,
                'vip_expires_at' => null,
                'nip_nuptk' => '198705142011011008',
                'school_name' => 'SMP Negeri 1 Bojonegoro',
                'principal_name' => 'Drs. H. Bambang Sutrisno, M.Pd.',
                'principal_nip' => '196903211995121003',
            ]);
            $teacher->save();

            $userId = (int) $teacher->id;

            // Bersihkan data demo lama milik akun ini saja agar seeder 100% idempoten
            GradeSummary::where('user_id', $userId)->delete();
            StudentScore::where('user_id', $userId)->delete();
            AssessmentComponent::withTrashed()->where('user_id', $userId)->forceDelete();
            Student::withTrashed()->where('user_id', $userId)->forceDelete();
            Classroom::withTrashed()->where('user_id', $userId)->forceDelete();
            Subject::withTrashed()->where('user_id', $userId)->forceDelete();
            AcademicYear::withTrashed()->where('user_id', $userId)->forceDelete();
            AuditLog::where('user_id', $userId)->delete();

            // 2. Tahun Ajaran (1 arsip nonaktif + 1 Tahun Ajaran Aktif 2026/2027 Ganjil)
            AcademicYear::create([
                'user_id' => $userId,
                'year_label' => '2025/2026',
                'semester' => 'Genap',
                'is_active' => false,
            ]);

            $activeYear = AcademicYear::create([
                'user_id' => $userId,
                'year_label' => '2026/2027',
                'semester' => 'Ganjil',
                'is_active' => true,
            ]);

            // 3. Mata Pelajaran (KKM 75.00)
            $matematika = Subject::create([
                'user_id' => $userId,
                'name' => 'Matematika',
                'code' => 'MTK',
                'kkm' => 75.00,
                'rounding_mode' => 'decimal_2',
                'remedial_rule' => 'cap_kkm',
            ]);

            $ipa = Subject::create([
                'user_id' => $userId,
                'name' => 'Ilmu Pengetahuan Alam (IPA)',
                'code' => 'IPA',
                'kkm' => 75.00,
                'rounding_mode' => 'nearest_int',
                'remedial_rule' => 'cap_kkm',
            ]);

            $subjects = [$matematika, $ipa];

            // 4. Konfigurasi 6 Rombel (7A, 7B, 8A, 8B, 9A, 9B) -> Total 186 Siswa
            $classSpecs = [
                ['name' => '7A', 'count' => 32, 'nis_prefix' => '2627', 'nis_start' => 1, 'complete' => true],
                ['name' => '7B', 'count' => 31, 'nis_prefix' => '2627', 'nis_start' => 33, 'complete' => true],
                ['name' => '8A', 'count' => 31, 'nis_prefix' => '2526', 'nis_start' => 1, 'complete' => true],
                ['name' => '8B', 'count' => 30, 'nis_prefix' => '2526', 'nis_start' => 32, 'complete' => true],
                ['name' => '9A', 'count' => 32, 'nis_prefix' => '2425', 'nis_start' => 1, 'complete' => true],
                ['name' => '9B', 'count' => 30, 'nis_prefix' => '2425', 'nis_start' => 33, 'complete' => false],
            ];

            $componentBlueprint = [
                ['name' => 'Tugas Harian', 'weight' => 25.00, 'order' => 1],
                ['name' => 'Ulangan Harian (UH)', 'weight' => 25.00, 'order' => 2],
                ['name' => 'PTS / UTS', 'weight' => 25.00, 'order' => 3],
                ['name' => 'PAS / UAS', 'weight' => 25.00, 'order' => 4],
            ];

            $rosterPool = $this->generateUniqueIndonesianStudents(190);
            $rosterCursor = 0;
            $now = now();

            foreach ($classSpecs as $classSpec) {
                $classroom = Classroom::create([
                    'user_id' => $userId,
                    'academic_year_id' => $activeYear->id,
                    'name' => $classSpec['name'],
                ]);

                // Buat siswa untuk kelas ini (diurutkan alfabetis agar nomor absen & NIS rapi)
                $classStudentsRaw = array_slice($rosterPool, $rosterCursor, $classSpec['count']);
                $rosterCursor += $classSpec['count'];

                usort($classStudentsRaw, fn (array $a, array $b): int => strcmp($a['full_name'], $b['full_name']));

                $students = [];
                foreach ($classStudentsRaw as $idx => $person) {
                    $nisNumber = $classSpec['nis_start'] + $idx;
                    $nisCode = $classSpec['nis_prefix'].str_pad((string) $nisNumber, 3, '0', STR_PAD_LEFT);

                    $students[] = Student::create([
                        'user_id' => $userId,
                        'class_id' => $classroom->id,
                        'student_code' => $nisCode,
                        'full_name' => $person['full_name'],
                        'gender' => $person['gender'],
                        'status' => 'active',
                    ]);
                }

                // Buat komponen bobot (total 100%) & nilai untuk masing-masing mata pelajaran
                foreach ($subjects as $subjectIdx => $subject) {
                    $components = [];
                    foreach ($componentBlueprint as $bp) {
                        $components[] = AssessmentComponent::create([
                            'user_id' => $userId,
                            'class_id' => $classroom->id,
                            'subject_id' => $subject->id,
                            'name' => $bp['name'],
                            'weight_percentage' => $bp['weight'],
                            'sort_order' => $bp['order'],
                        ]);
                    }

                    // Pilih 5 indeks siswa di kelas ini yang nilainya di bawah KKM (55-72) untuk demo Remedial
                    $studentCount = count($students);
                    $remedialIndices = $this->pickRemedialIndices($studentCount, 5, $subjectIdx);
                    $scoreRows = [];

                    foreach ($students as $sIdx => $student) {
                        $isRemedialProfile = in_array($sIdx, $remedialIndices, true);
                        $isHighAchiever = ! $isRemedialProfile && (($sIdx + $subjectIdx) % 5 === 0);

                        foreach ($components as $cIdx => $component) {
                            if (! $classSpec['complete']) {
                                // Kelas 9B: PTS (index 2) & PAS (index 3) sengaja dikosongkan (null) untuk live demo input nilai.
                                // Di kolom UH (index 1), kosongkan juga 4 sel terakhir agar fitur "Isi Kosong (Bulk Fill)" siap didemokan.
                                if ($cIdx >= 2) {
                                    $score = null;
                                } elseif ($cIdx === 1 && $sIdx >= ($studentCount - 4)) {
                                    $score = null;
                                } else {
                                    $score = $isRemedialProfile
                                        ? (float) mt_rand(60, 72)
                                        : (float) mt_rand(78, 95);
                                }
                            } else {
                                // Kelas 7A, 7B, 8A, 8B, 9A: Seluruh 4 komponen terisi lengkap
                                if ($isRemedialProfile) {
                                    $score = (float) mt_rand(56, 71);
                                } elseif ($isHighAchiever) {
                                    $score = (float) mt_rand(90, 97);
                                } else {
                                    $score = (float) mt_rand(77, 89);
                                }
                            }

                            $scoreRows[] = [
                                'user_id' => $userId,
                                'student_id' => $student->id,
                                'component_id' => $component->id,
                                'score' => $score,
                                'notes' => null,
                                'updated_by' => $userId,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }

                    foreach (array_chunk($scoreRows, 250) as $chunk) {
                        StudentScore::insert($chunk);
                    }

                    // Hitung GradeSummary resmi menggunakan GradeCalculationService
                    $gradeService->recalculateForClassSubject($userId, $classroom, $subject);

                    // Contoh 1 siswa di 7A (Matematika) yang sudah mengikuti Remedial & Tuntas (KKM 75),
                    // sementara 4 siswa remedial lainnya tetap berstatus REMEDIAL untuk didemokan secara live.
                    if ($classSpec['name'] === '7A' && $subject->code === 'MTK' && ! empty($remedialIndices)) {
                        $sampleRemStudent = $students[$remedialIndices[0]];
                        $summary = GradeSummary::where('user_id', $userId)
                            ->where('student_id', $sampleRemStudent->id)
                            ->where('subject_id', $subject->id)
                            ->where('academic_year_id', $activeYear->id)
                            ->first();

                        if ($summary && $summary->original_score !== null && (float) $summary->original_score < (float) $subject->kkm) {
                            $remResult = $gradeService->applyRemedial(
                                (float) $summary->original_score,
                                84.00,
                                (float) $subject->kkm,
                                'cap_kkm',
                                (string) $subject->rounding_mode
                            );

                            $summary->update([
                                'remedial_score' => $remResult['remedial_score'],
                                'remedial_rule' => $remResult['remedial_rule'],
                                'final_score' => $remResult['final_score'],
                                'status' => $remResult['status'],
                                'is_remedial_passed' => $remResult['is_remedial_passed'],
                                'calculated_at' => $now,
                            ]);
                        }
                    }
                }
            }

            // 5. Tambahkan Riwayat Aktivitas (Audit Log) agar tampilan Dashboard tampak hidup
            AuditLogger::log(
                $userId,
                'UPDATE_PROFILE',
                'User',
                $userId,
                'Melengkapi profil guru dan identitas SMP Negeri 1 Bojonegoro untuk kop cetak rapor.'
            );
            AuditLogger::log(
                $userId,
                'IMPORT_STUDENTS',
                'User',
                $userId,
                'Memuat data 186 siswa aktif pada 6 rombel (Kelas 7A, 7B, 8A, 8B, 9A, dan 9B).'
            );
            AuditLogger::log(
                $userId,
                'UPDATE_SCORE',
                'User',
                $userId,
                'Menyimpan rekapitulasi nilai lengkap kelas 7A–9A serta draf penilaian awal kelas 9B.'
            );
        });
    }

    /**
     * Memilih indeks siswa secara tersebar merata di dalam kelas untuk skenario nilai di bawah KKM.
     *
     * @return list<int>
     */
    private function pickRemedialIndices(int $totalStudents, int $remedialCount, int $offsetSeed): array
    {
        $indices = [];
        $step = max(3, intdiv($totalStudents, $remedialCount + 1));

        for ($i = 1; $i <= $remedialCount; $i++) {
            $idx = (($i * $step) + ($offsetSeed * 2)) % $totalStudents;
            if (! in_array($idx, $indices, true)) {
                $indices[] = $idx;
            }
        }

        return $indices;
    }

    /**
     * Menghasilkan daftar siswa Indonesia unik dan realistis dengan variasi gender L dan P.
     *
     * @return list<array{full_name: string, gender: string}>
     */
    private function generateUniqueIndonesianStudents(int $needed): array
    {
        $maleFirst = [
            'Ahmad', 'Bagas', 'Bima', 'Chandra', 'Daffa', 'Dimas', 'Erlangga', 'Fajar',
            'Farhan', 'Galih', 'Gilang', 'Hafiz', 'Hendra', 'Ilham', 'Irfan', 'Kevin',
            'Luthfi', 'Muhammad', 'Naufal', 'Pratama', 'Rafi', 'Rangga', 'Reza', 'Rizky',
            'Satria', 'Taufik', 'Wahyu', 'Yusuf', 'Zaki', 'Aldi', 'Arjuna', 'Bayu',
        ];

        $maleMiddle = [
            'Aditya', 'Akbar', 'Alfarizi', 'Ananda', 'Arya', 'Dwi', 'Fadillah', 'Firmansyah',
            'Hidayat', 'Kurnia', 'Mahendra', 'Maulana', 'Nugraha', 'Pradana', 'Putra', 'Ramadhan',
            'Saputra', 'Setiawan', 'Surya', 'Wicaksono',
        ];

        $femaleFirst = [
            'Adinda', 'Aisyah', 'Alyssa', 'Amanda', 'Anisa', 'Aulia', 'Bella', 'Citra',
            'Dewi', 'Dinda', 'Eka', 'Farah', 'Fitri', 'Gita', 'Hana', 'Indah',
            'Intan', 'Kartika', 'Laras', 'Melati', 'Nabila', 'Nadia', 'Najwa', 'Putri',
            'Rahma', 'Rania', 'Salsabila', 'Shafa', 'Siti', 'Tiara', 'Vania', 'Zahra',
        ];

        $femaleMiddle = [
            'Amelia', 'Anggraini', 'Ayu', 'Azzahra', 'Cahyani', 'Damayanti', 'Febrianti', 'Handayani',
            'Khairunnisa', 'Kusuma', 'Lestari', 'Maharani', 'Novitasari', 'Nuraini', 'Permata', 'Puspita',
            'Rahmawati', 'Safitri', 'Utami', 'Wulandari',
        ];

        $lastNames = [
            'Pratama', 'Wijaya', 'Susanto', 'Santoso', 'Nugroho', 'Wibowo', 'Kusumo', 'Hartono',
            'Purnomo', 'Hidayatullah', 'Firmansyah', 'Wardhana', 'Syahputra', 'Gunawan', 'Hermawan',
            'Permadi', 'Sulistyo', 'Prasetyo', 'Budiman', 'Ramadhani', 'Kuswandi', 'Subagyo',
        ];

        $used = [];
        $result = [];
        $i = 0;

        while (count($result) < $needed && $i < 2000) {
            $isFemale = ($i % 2 === 1);
            $gender = $isFemale ? 'P' : 'L';
            $idx = intdiv($i, 2);

            if ($isFemale) {
                $f = $femaleFirst[$idx % count($femaleFirst)];
                $m = $femaleMiddle[($idx * 7 + intdiv($idx, count($femaleFirst))) % count($femaleMiddle)];
            } else {
                $f = $maleFirst[$idx % count($maleFirst)];
                $m = $maleMiddle[($idx * 7 + intdiv($idx, count($maleFirst))) % count($maleMiddle)];
            }

            $useThreeWords = ($idx % 3 !== 0);
            $l = $lastNames[($idx * 5 + intdiv($idx, count($maleMiddle)) + ($isFemale ? 3 : 0)) % count($lastNames)];

            if ($f === $m) {
                $m = $l;
                $useThreeWords = false;
            }

            $fullName = $useThreeWords && $l !== $m && $l !== $f
                ? "{$f} {$m} {$l}"
                : "{$f} {$m}";

            if (! isset($used[$fullName])) {
                $used[$fullName] = true;
                $result[] = [
                    'full_name' => $fullName,
                    'gender' => $gender,
                ];
            }

            $i++;
        }

        return $result;
    }
}
