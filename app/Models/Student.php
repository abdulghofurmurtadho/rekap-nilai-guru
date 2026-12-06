<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use BelongsToUser, SoftDeletes;

    protected $fillable = [
        'user_id',
        'class_id',
        'student_code',
        'full_name',
        'gender',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'student_code' => 'string',
        ];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(StudentScore::class, 'student_id');
    }

    public function gradeSummaries(): HasMany
    {
        return $this->hasMany(GradeSummary::class, 'student_id');
    }
}
