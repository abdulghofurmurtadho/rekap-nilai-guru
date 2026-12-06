<?php

namespace Tests\Feature;

use App\Models\AssessmentComponent;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\GradeSummary;
use App\Models\Student;
use App\Models\StudentScore;
use App\Models\Subject;
use App\Models\User;
use App\Services\GradeCalculationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradingAndComponentsTest extends TestCase
{
    use RefreshDatabase;

    private function demoTeacher(): User
    {
        $this->seed(DatabaseSeeder::class);

        return User::where('email', 'guru@sekolah.sch.id')->firstOrFail();
    }

    public function test_components_batch_rejects_total_weight_not_equal_to_100(): void
    {
        $teacher = $this->demoTeacher();
        $class = Classroom::ownedBy($teacher->id)->firstOrFail();
        $subject = Subject::ownedBy($teacher->id)->firstOrFail();

        $this->actingAs($teacher)->get('/components')->assertOk();

        $response = $this->actingAs($teacher)->post('/components/batch', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'components' => [
                ['name' => 'Tugas', 'weight_percentage' => 40],
                ['name' => 'UAS', 'weight_percentage' => 50],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('components');
    }

    public function test_components_batch_saves_when_total_weight_is_100_and_soft_deletes_removed(): void
    {
        $teacher = $this->demoTeacher();
        $class = Classroom::ownedBy($teacher->id)->firstOrFail();
        $subject = Subject::ownedBy($teacher->id)->firstOrFail();

        $oldComponents = AssessmentComponent::ownedBy($teacher->id)
            ->where('class_id', $class->id)
            ->where('subject_id', $subject->id)
            ->orderBy('sort_order')
            ->get();

        $response = $this->actingAs($teacher)->post('/components/batch', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'components' => [
                ['id' => $oldComponents[0]->id, 'name' => 'Tugas & Kuis', 'weight_percentage' => 40],
                ['id' => $oldComponents[2]->id, 'name' => 'Ujian Akhir', 'weight_percentage' => 60],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        // Komponen UTS yang dihapus harus soft-deleted
        $this->assertSoftDeleted('assessment_components', ['id' => $oldComponents[1]->id]);
        $this->assertDatabaseHas('assessment_components', [
            'id' => $oldComponents[0]->id,
            'name' => 'Tugas & Kuis',
            'weight_percentage' => 40.00,
        ]);
        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'UPDATE_COMPONENTS')->exists());
    }

    public function test_spreadsheet_save_calculates_weighted_scores_kkm_status_zero_vs_null_and_stats(): void
    {
        $teacher = $this->demoTeacher();
        $class = Classroom::ownedBy($teacher->id)->firstOrFail();
        $subject = Subject::ownedBy($teacher->id)->firstOrFail(); // KKM 75, decimal_2

        $components = AssessmentComponent::ownedBy($teacher->id)
            ->where('class_id', $class->id)
            ->where('subject_id', $subject->id)
            ->orderBy('sort_order')
            ->get(); // Tugas 30%, UTS 30%, UAS 40%

        $students = Student::ownedBy($teacher->id)
            ->where('class_id', $class->id)
            ->orderBy('full_name')
            ->get();

        // Pastikan halaman spreadsheet memuat key localStorage & beforeunload
        $expectedDraftKey = "draft_scores_{$teacher->id}_{$class->id}_{$subject->id}";
        $this->actingAs($teacher)->get('/grades')
            ->assertOk()
            ->assertSee('draft_scores_${userId}_${classId}_${subjectId}', false)
            ->assertSee('beforeunload', false);

        // Siswa 0: 80*0.3 + 70*0.3 + 90*0.4 = 24 + 21 + 36 = 81.00 -> TUNTAS
        // Siswa 1: 60*0.3 + 65*0.3 + 70*0.4 = 18 + 19.5 + 28 = 65.50 -> REMEDIAL
        // Siswa 2: 0, 0, 0 -> 0.00 -> REMEDIAL (nilai 0 sah, bukan BELUM_LENGKAP!)
        // Siswa 3: 80, null, 90 -> null -> BELUM_LENGKAP (NULL tidak diubah jadi 0!)
        // Siswa 4: 100, 100, 100 -> 100.00 -> TUNTAS
        $scoresPayload = [
            $students[0]->id => [
                $components[0]->id => 80,
                $components[1]->id => 70,
                $components[2]->id => 90,
            ],
            $students[1]->id => [
                $components[0]->id => 60,
                $components[1]->id => 65,
                $components[2]->id => 70,
            ],
            $students[2]->id => [
                $components[0]->id => 0,
                $components[1]->id => 0,
                $components[2]->id => 0,
            ],
            $students[3]->id => [
                $components[0]->id => 80,
                $components[1]->id => null,
                $components[2]->id => 90,
            ],
            $students[4]->id => [
                $components[0]->id => 100,
                $components[1]->id => 100,
                $components[2]->id => 100,
            ],
        ];

        $response = $this->actingAs($teacher)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => $scoresPayload,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath("summaries.{$students[0]->id}.final_score", 81)
            ->assertJsonPath("summaries.{$students[0]->id}.status", 'TUNTAS')
            ->assertJsonPath("summaries.{$students[1]->id}.final_score", 65.5)
            ->assertJsonPath("summaries.{$students[1]->id}.status", 'REMEDIAL')
            ->assertJsonPath("summaries.{$students[2]->id}.final_score", 0)
            ->assertJsonPath("summaries.{$students[2]->id}.status", 'REMEDIAL')
            ->assertJsonPath("summaries.{$students[3]->id}.final_score", null)
            ->assertJsonPath("summaries.{$students[3]->id}.status", 'BELUM_LENGKAP')
            ->assertJsonPath('stats.tuntas_count', 2)
            ->assertJsonPath('stats.remedial_count', 2)
            ->assertJsonPath('stats.incomplete_count', 1)
            ->assertJsonPath('stats.highest', 100)
            ->assertJsonPath('stats.lowest', 0);

        // Pastikan NULL benar-benar tersimpan NULL di DB (bukan 0)
        $nullScore = StudentScore::where('student_id', $students[3]->id)
            ->where('component_id', $components[1]->id)
            ->firstOrFail();
        $this->assertNull($nullScore->score);

        // Pastikan grade_summaries tersimpan
        $this->assertDatabaseHas('grade_summaries', [
            'student_id' => $students[0]->id,
            'subject_id' => $subject->id,
            'status' => 'TUNTAS',
        ]);

        // Pastikan filter cepat Remedial Saja hanya menampilkan siswa Remedial
        $this->actingAs($teacher)->get("/grades?class_id={$class->id}&subject_id={$subject->id}&status=remedial")
            ->assertOk()
            ->assertSee($students[1]->full_name)
            ->assertSee($students[2]->full_name)
            ->assertDontSee($students[0]->full_name);

        $this->assertTrue(AuditLog::ownedBy($teacher->id)->where('action', 'UPDATE_SCORE')->exists());
        $this->assertNotEmpty($expectedDraftKey);
    }

    public function test_save_scores_rejects_out_of_range_and_blocks_if_weights_incomplete(): void
    {
        $teacher = $this->demoTeacher();
        $class = Classroom::ownedBy($teacher->id)->firstOrFail();
        $subject = Subject::ownedBy($teacher->id)->firstOrFail();
        $component = AssessmentComponent::ownedBy($teacher->id)->firstOrFail();
        $student = Student::ownedBy($teacher->id)->firstOrFail();

        // Nilai > 100 harus ditolak 422
        $this->actingAs($teacher)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [
                $student->id => [$component->id => 105],
            ],
        ])->assertStatus(422);

        $this->assertSame(0, StudentScore::count());

        // Jika bobot total tidak 100%, finalisasi diblokir 422
        $component->delete(); // Sekarang total bobot hanya 70%
        $this->actingAs($teacher)->postJson('/grades/save', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'scores' => [
                $student->id => [],
            ],
        ])->assertStatus(422);
    }

    public function test_rounding_modes_follow_prd_rules(): void
    {
        $service = new GradeCalculationService();

        $this->assertSame(78.46, $service->applyRounding(78.456, 'decimal_2'));
        $this->assertSame(78.5, $service->applyRounding(78.456, 'decimal_1'));
        $this->assertSame(79.0, $service->applyRounding(78.50, 'nearest_int'));
        $this->assertSame(78.0, $service->applyRounding(78.49, 'nearest_int'));
    }

    public function test_other_teacher_cannot_save_scores_to_another_teachers_class(): void
    {
        $teacherA = $this->demoTeacher();
        $classA = Classroom::ownedBy($teacherA->id)->firstOrFail();
        $subjectA = Subject::ownedBy($teacherA->id)->firstOrFail();
        $studentA = Student::ownedBy($teacherA->id)->firstOrFail();
        $componentA = AssessmentComponent::ownedBy($teacherA->id)->firstOrFail();

        $teacherB = User::factory()->create();

        $this->actingAs($teacherB)->postJson('/grades/save', [
            'class_id' => $classA->id,
            'subject_id' => $subjectA->id,
            'scores' => [
                $studentA->id => [$componentA->id => 90],
            ],
        ])->assertNotFound();
    }
}
