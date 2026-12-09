<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToUser
{
    protected static function bootBelongsToUser(): void
    {
        static::creating(function ($model): void {
            if (empty($model->user_id) && Auth::check()) {
                $model->user_id = Auth::id();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOwnedBy(Builder $query, ?int $userId = null): Builder
    {
        $ownerId = $userId ?? Auth::id();

        if ($ownerId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where($this->getTable().'.user_id', (int) $ownerId);
    }
}
