<?php

namespace App\Services;

class ReportDescriptionService
{
    /**
     * Merangkai kalimat deskripsi rapor yang baku dan sopan berdasarkan predikat Nilai Akhir.
     *
     * Predikat:
     * - Sangat Baik     : >= 90
     * - Baik            : >= KKM + 5
     * - Cukup           : >= KKM
     * - Perlu Bimbingan : < KKM
     *
     * @return array{predicate: string, description: string}
     */
    public function generate(
        string $studentName,
        ?float $finalScore,
        float $kkm,
        string $subjectName,
        string $topicSummary
    ): array {
        $cleanTopic = trim(rtrim(trim($topicSummary), '.'));
        if ($finalScore === null || $cleanTopic === '') {
            return [
                'predicate' => '-',
                'description' => '',
            ];
        }

        $cleanName = trim($studentName);
        $cleanSubject = trim($subjectName);

        if ($finalScore >= 90.0) {
            return [
                'predicate' => 'Sangat Baik',
                'description' => "Ananda {$cleanName} menunjukkan penguasaan yang sangat baik dalam mata pelajaran {$cleanSubject}, khususnya pada materi {$cleanTopic}.",
            ];
        }

        if ($finalScore >= ($kkm + 5.0)) {
            return [
                'predicate' => 'Baik',
                'description' => "Ananda {$cleanName} menunjukkan penguasaan yang baik dalam mata pelajaran {$cleanSubject}, khususnya pada materi {$cleanTopic}.",
            ];
        }

        if ($finalScore >= $kkm) {
            return [
                'predicate' => 'Cukup',
                'description' => "Ananda {$cleanName} menunjukkan penguasaan yang cukup baik dalam mata pelajaran {$cleanSubject} pada materi {$cleanTopic}, dan masih dapat terus ditingkatkan.",
            ];
        }

        return [
            'predicate' => 'Perlu Bimbingan',
            'description' => "Ananda {$cleanName} perlu bimbingan lebih lanjut dalam mata pelajaran {$cleanSubject}, khususnya pada materi {$cleanTopic}.",
        ];
    }
}
