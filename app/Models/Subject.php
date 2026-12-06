<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subject extends Model
{
    use BelongsToUser, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'code',
        'kkm',
        'rounding_mode',
        'remedial_rule',
    ];

    protected function casts(): array
    {
        return [
            'kkm' => 'decimal:2',
        ];
    }

    public function assessmentComponents(): HasMany
    {
        return $this->hasMany(AssessmentComponent::class, 'subject_id');
    }

    public function gradeSummaries(): HasMany
    {
        return $this->hasMany(GradeSummary::class, 'subject_id');
    }
}
