<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AssessmentComponent;
use App\Models\Classroom;
use App\Models\GradeSummary;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BackupService
{
    public const SCHEMA_VERSION = '1.0.0';

    public const MAX_ROWS_PER_TABLE = 50000;

    /**
     * Membuat snapshot lengkap seluruh data milik guru tersebut.
     *
     * @return array<string, mixed>
     */
    public function createSnapshot(User $user): array
    {
        $userId = $user->id;

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'app_name' => 'RekapNilai Guru',
            'exported_at' => now()->toIso8601String(),
            'user_profile' => [
                'name' => $user->name,
                'nip_nuptk' => $user->nip_nuptk,
                'school_name' => $user->school_name,
                'principal_name' => $user->principal_name,
                'principal_nip' => $user->principal_nip,
            ],
            'data' => [
                'academic_years' => AcademicYear::withTrashed()->where('user_id', $userId)->orderBy('id')->get()->toArray(),
                'classes' => Classroom::withTrashed()->where('user_id', $userId)->orderBy('id')->get()->toArray(),
                'subjects' => Subject::withTrashed()->where('user_id', $userId)->orderBy('id')->get()->toArray(),
                'students' => Student::withTrashed()->where('user_id', $userId)->orderBy('id')->get()->toArray(),
                'assessment_components' => AssessmentComponent::withTrashed()->where('user_id', $userId)->orderBy('id')->get()->toArray(),
                'student_scores' => StudentScore::where('user_id', $userId)->orderBy('id')->get()->toArray(),
                'grade_summaries' => GradeSummary::where('user_id', $userId)->orderBy('id')->get()->toArray(),
            ],
        ];
    }

    /**
     * Menyimpan auto-safety checkpoint sebelum menimpa data saat restore.
     */
    public function saveSafetyCheckpoint(User $user): string
    {
        $snapshot = $this->createSnapshot($user);
        $filename = 'pre_restore_'.now()->format('Ymd_His').'_'.bin2hex(random_bytes(3)).'.json';
        $relativePath = "safety_backups/user_{$user->id}/{$filename}";

        Storage::disk('local')->put(
            $relativePath,
            json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        return $filename;
    }

    /**
     * Daftar safety backup milik guru yang tersimpan di server.
     *
     * @return array<int, array{filename: string, size_kb: float, modified_at: string}>
     */
    public function listSafetyCheckpoints(User $user): array
    {
        $dir = "safety_backups/user_{$user->id}";
        if (! Storage::disk('local')->exists($dir)) {
            return [];
        }

        $files = Storage::disk('local')->files($dir);
        rsort($files);

        $list = [];
        foreach (array_slice($files, 0, 10) as $path) {
            $list[] = [
                'filename' => basename($path),
                'size_kb' => round(Storage::disk('local')->size($path) / 1024, 2),
                'modified_at' => date('d/m/Y H:i:s', Storage::disk('local')->lastModified($path)),
            ];
        }

        return $list;
    }

    /**
     * Memvalidasi struktur file backup JSON sebelum restore.
     */
    public function validatePayload(mixed $payload): ?string
    {
        if (! is_array($payload)) {
            return 'Format JSON backup tidak valid.';
        }

        if (empty($payload['schema_version']) || empty($payload['exported_at'])) {
            return 'Metadata backup (schema_version / exported_at) tidak ditemukan.';
        }

        if (! isset($payload['data']) || ! is_array($payload['data'])) {
            return 'Bagian data utama tidak ditemukan di file backup.';
        }

        $requiredKeys = [
            'academic_years',
            'classes',
            'subjects',
            'students',
            'assessment_components',
            'student_scores',
            'grade_summaries',
        ];

        foreach ($requiredKeys as $key) {
            if (! array_key_exists($key, $payload['data']) || ! is_array($payload['data'][$key])) {
                return "Struktur backup tidak lengkap: tabel '{$key}' tidak valid.";
            }
            if (count($payload['data'][$key]) > self::MAX_ROWS_PER_TABLE) {
                return "Backup ditolak: jumlah baris tabel '{$key}' melebihi batas aman (".self::MAX_ROWS_PER_TABLE.').';
            }
        }

        // Skema baris per tabel: kolom wajib + validasi tipe/enum/panjang agar data malformasi tidak masuk DB
        $rules = [
            'academic_years' => ['id' => 'int', 'year_label' => 'str:20', 'semester' => 'enum:Ganjil,Genap'],
            'classes' => ['id' => 'int', 'academic_year_id' => 'int', 'name' => 'str:50'],
            'subjects' => ['id' => 'int', 'name' => 'str:100', 'kkm' => 'num:0,100', 'rounding_mode' => 'enum:nearest_int,decimal_1,decimal_2'],
            'students' => ['id' => 'int', 'class_id' => 'int', 'student_code' => 'str:50', 'full_name' => 'str:150'],
            'assessment_components' => ['id' => 'int', 'class_id' => 'int', 'subject_id' => 'int', 'name' => 'str:100', 'weight_percentage' => 'num:0,100'],
            'student_scores' => ['student_id' => 'int', 'component_id' => 'int', 'score' => 'num?:0,100'],
            'grade_summaries' => ['student_id' => 'int', 'subject_id' => 'int', 'academic_year_id' => 'int'],
        ];

        foreach ($rules as $table => $columns) {
            foreach ($payload['data'][$table] as $i => $row) {
                if (! is_array($row)) {
                    return "Baris ke-".($i + 1)." pada tabel '{$table}' tidak valid.";
                }
                foreach ($columns as $col => $rule) {
                    if (! $this->valueMatches($row, $col, $rule)) {
                        return "Data tidak valid pada tabel '{$table}' baris ke-".($i + 1).", kolom '{$col}'.";
                    }
                }
            }
        }

        foreach (['gender' => ['L', 'P'], 'status' => ['active', 'moved', 'graduated']] as $col => $allowed) {
            foreach ($payload['data']['students'] as $i => $row) {
                if (isset($row[$col]) && $row[$col] !== null && ! in_array($row[$col], $allowed, true)) {
                    return "Nilai '{$col}' tidak valid pada tabel 'students' baris ke-".($i + 1).'.';
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function valueMatches(array $row, string $col, string $rule): bool
    {
        $nullable = str_contains($rule, '?');
        $rule = str_replace('?', '', $rule);

        if (! array_key_exists($col, $row)) {
            return $nullable;
        }

        $value = $row[$col];
        if ($value === null) {
            return $nullable;
        }

        [$type, $arg] = array_pad(explode(':', $rule, 2), 2, '');

        return match ($type) {
            'int' => is_int($value) && $value > 0,
            'str' => is_string($value) && trim($value) !== '' && mb_strlen($value) <= (int) $arg,
            'enum' => is_string($value) && in_array($value, explode(',', $arg), true),
            'num' => is_numeric($value)
                && (float) $value >= (float) explode(',', $arg)[0]
                && (float) $value <= (float) explode(',', $arg)[1],
            default => false,
        };
    }

    /**
     * Memulihkan seluruh data milik guru secara atomic dengan ID remapping aman multi-tenant.
     *
     * @param  array<string, mixed>  $payload
     * @return array{safety_file: string, counts: array<string, int>}
     *
     * @throws Throwable
     */
    public function restoreForUser(User $user, array $payload): array
    {
        $userId = $user->id;
        $safetyFile = $this->saveSafetyCheckpoint($user);
        $data = $payload['data'];

        $counts = [
            'academic_years' => 0,
            'classes' => 0,
            'subjects' => 0,
            'students' => 0,
            'assessment_components' => 0,
            'student_scores' => 0,
            'grade_summaries' => 0,
        ];

        DB::beginTransaction();

        try {
            // Hapus data existing milik guru ini saja (urutan child -> parent agar FK aman)
            GradeSummary::where('user_id', $userId)->delete();
            StudentScore::where('user_id', $userId)->delete();
            AssessmentComponent::withTrashed()->where('user_id', $userId)->forceDelete();
            Student::withTrashed()->where('user_id', $userId)->forceDelete();
            Classroom::withTrashed()->where('user_id', $userId)->forceDelete();
            Subject::withTrashed()->where('user_id', $userId)->forceDelete();
            AcademicYear::withTrashed()->where('user_id', $userId)->forceDelete();

            // Pulihkan profil sekolah jika ada
            if (! empty($payload['user_profile']) && is_array($payload['user_profile'])) {
                $profile = array_map(
                    fn ($v) => is_string($v) ? mb_substr($v, 0, 150) : null,
                    $payload['user_profile']
                );
                $user->update([
                    'name' => ! empty($profile['name']) ? $profile['name'] : $user->name,
                    'nip_nuptk' => $profile['nip_nuptk'] ?? $user->nip_nuptk,
                    'school_name' => $profile['school_name'] ?? $user->school_name,
                    'principal_name' => $profile['principal_name'] ?? $user->principal_name,
                    'principal_nip' => $profile['principal_nip'] ?? $user->principal_nip,
                ]);
            }

            $yearIdMap = [];
            foreach ($data['academic_years'] as $row) {
                $newRecord = AcademicYear::create([
                    'user_id' => $userId,
                    'year_label' => $row['year_label'],
                    'semester' => $row['semester'],
                    'is_active' => (bool) ($row['is_active'] ?? false),
                ]);
                if (! empty($row['deleted_at'])) {
                    $newRecord->delete();
                }
                $yearIdMap[$row['id']] = $newRecord->id;
                $counts['academic_years']++;
            }

            $classIdMap = [];
            foreach ($data['classes'] as $row) {
                if (! isset($yearIdMap[$row['academic_year_id']])) {
                    continue;
                }
                $newRecord = Classroom::create([
                    'user_id' => $userId,
                    'academic_year_id' => $yearIdMap[$row['academic_year_id']],
                    'name' => $row['name'],
                ]);
                if (! empty($row['deleted_at'])) {
                    $newRecord->delete();
                }
                $classIdMap[$row['id']] = $newRecord->id;
                $counts['classes']++;
            }

            $subjectIdMap = [];
            foreach ($data['subjects'] as $row) {
                $newRecord = Subject::create([
                    'user_id' => $userId,
                    'name' => $row['name'],
                    'code' => $row['code'] ?? null,
                    'kkm' => $row['kkm'] ?? 75.00,
                    'rounding_mode' => $row['rounding_mode'] ?? 'decimal_2',
                    'remedial_rule' => in_array($row['remedial_rule'] ?? 'cap_kkm', ['cap_kkm', 'highest'], true)
                        ? ($row['remedial_rule'] ?? 'cap_kkm')
                        : 'cap_kkm',
                ]);
                if (! empty($row['deleted_at'])) {
                    $newRecord->delete();
                }
                $subjectIdMap[$row['id']] = $newRecord->id;
                $counts['subjects']++;
            }

            $studentIdMap = [];
            foreach ($data['students'] as $row) {
                if (! isset($classIdMap[$row['class_id']])) {
                    continue;
                }
                $newRecord = Student::create([
                    'user_id' => $userId,
                    'class_id' => $classIdMap[$row['class_id']],
                    'student_code' => (string) $row['student_code'],
                    'full_name' => $row['full_name'],
                    'gender' => $row['gender'] ?? null,
                    'status' => $row['status'] ?? 'active',
                ]);
                if (! empty($row['deleted_at'])) {
                    $newRecord->delete();
                }
                $studentIdMap[$row['id']] = $newRecord->id;
                $counts['students']++;
            }

            $componentIdMap = [];
            foreach ($data['assessment_components'] as $row) {
                if (! isset($classIdMap[$row['class_id']]) || ! isset($subjectIdMap[$row['subject_id']])) {
                    continue;
                }
                $newRecord = AssessmentComponent::create([
                    'user_id' => $userId,
                    'class_id' => $classIdMap[$row['class_id']],
                    'subject_id' => $subjectIdMap[$row['subject_id']],
                    'name' => $row['name'],
                    'weight_percentage' => $row['weight_percentage'],
                    'sort_order' => $row['sort_order'] ?? 1,
                ]);
                if (! empty($row['deleted_at'])) {
                    $newRecord->delete();
                }
                $componentIdMap[$row['id']] = $newRecord->id;
                $counts['assessment_components']++;
            }

            foreach ($data['student_scores'] as $row) {
                if (! isset($studentIdMap[$row['student_id']]) || ! isset($componentIdMap[$row['component_id']])) {
                    continue;
                }
                StudentScore::create([
                    'user_id' => $userId,
                    'student_id' => $studentIdMap[$row['student_id']],
                    'component_id' => $componentIdMap[$row['component_id']],
                    'score' => $row['score'],
                    'notes' => $row['notes'] ?? null,
                    'updated_by' => $userId,
                ]);
                $counts['student_scores']++;
            }

            foreach ($data['grade_summaries'] as $row) {
                if (
                    ! isset($studentIdMap[$row['student_id']])
                    || ! isset($subjectIdMap[$row['subject_id']])
                    || ! isset($yearIdMap[$row['academic_year_id']])
                ) {
                    continue;
                }
                GradeSummary::create([
                    'user_id' => $userId,
                    'student_id' => $studentIdMap[$row['student_id']],
                    'subject_id' => $subjectIdMap[$row['subject_id']],
                    'academic_year_id' => $yearIdMap[$row['academic_year_id']],
                    'original_score' => $row['original_score'] ?? null,
                    'remedial_score' => $row['remedial_score'] ?? null,
                    'remedial_rule' => in_array($row['remedial_rule'] ?? null, ['cap_kkm', 'highest'], true) ? $row['remedial_rule'] : null,
                    'final_score' => $row['final_score'],
                    'status' => $row['status'] ?? 'BELUM_LENGKAP',
                    'is_remedial_passed' => (bool) ($row['is_remedial_passed'] ?? false),
                    'calculated_at' => now(),
                ]);
                $counts['grade_summaries']++;
            }

            DB::commit();

            return [
                'safety_file' => $safetyFile,
                'counts' => $counts,
            ];
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
