<?php

namespace App\Services;

use App\Models\Student;

class StudentCodeGenerator
{
    /**
     * Menghasilkan kode siswa unik otomatis (contoh: SW-0001) untuk user tertentu.
     *
     * @param  array<int, string>  $reservedCodes  Kode tambahan yang sudah dipesan di batch yang sama
     */
    public function generate(int $userId, array $reservedCodes = []): string
    {
        $existingCodes = Student::withTrashed()
            ->where('user_id', $userId)
            ->pluck('student_code')
            ->all();

        $takenLookup = array_flip(array_merge($existingCodes, $reservedCodes));

        $maxNumber = 0;
        foreach (array_keys($takenLookup) as $code) {
            if (preg_match('/^SW-(\d+)$/i', (string) $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $next = $maxNumber + 1;
        do {
            $candidate = 'SW-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (isset($takenLookup[$candidate]));

        return $candidate;
    }
}
