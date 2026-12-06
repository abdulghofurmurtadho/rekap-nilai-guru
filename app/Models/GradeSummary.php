<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeSummary extends Model
{
    use BelongsToUser;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'student_id',
        'subject_id',
        'academic_year_id',
        'original_score',
        'remedial_score',
        'remedial_rule',
        'final_score',
        'status',
        'is_remedial_passed',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'original_score' => 'decimal:2',
            'remedial_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'is_remedial_passed' => 'boolean',
            'calculated_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }
}
