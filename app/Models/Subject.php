<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subject extends Model
{
    use BelongsToUser, SoftDeletes;

    public const ROUNDING_LABELS = [
        'decimal_2' => '2 Desimal (78.46)',
        'decimal_1' => '1 Desimal (78.5)',
        'nearest_int' => 'Bilangan Bulat (79)',
    ];

    public const ROUNDING_SHORT_LABELS = [
        'decimal_2' => '2 Desimal',
        'decimal_1' => '1 Desimal',
        'nearest_int' => 'Bilangan Bulat',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'code',
        'kkm',
        'rounding_mode',
        'remedial_rule',
    ];

    public function roundingLabel(bool $withExample = false): string
    {
        $map = $withExample ? self::ROUNDING_LABELS : self::ROUNDING_SHORT_LABELS;

        return $map[$this->rounding_mode] ?? (string) $this->rounding_mode;
    }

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
