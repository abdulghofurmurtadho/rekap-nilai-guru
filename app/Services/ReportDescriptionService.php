<?php

namespace App\Services;

class ReportDescriptionService
{
    /**
     * Membuang karakter kontrol/baris baru dan merapikan spasi agar teks aman disalin & diekspor.
     */
    private function sanitize(string $text): string
    {
        $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text) ?? '';

        return trim(preg_replace('/\s{2,}/u', ' ', $text) ?? '');
    }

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
        $cleanTopic = trim(rtrim($this->sanitize($topicSummary), '.'));
        if ($finalScore === null || $cleanTopic === '') {
            return [
                'predicate' => '-',
                'description' => '',
            ];
        }

        $cleanName = $this->sanitize($studentName);
        $cleanSubject = $this->sanitize($subjectName);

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
