<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoucherCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'label',
        'duration_days',
        'is_lifetime',
        'max_uses',
        'used_count',
        'expires_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'duration_days' => 'integer',
            'is_lifetime' => 'boolean',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function hasRemainingQuota(): bool
    {
        return (int) $this->used_count < (int) $this->max_uses;
    }

    public function isRedeemable(): bool
    {
        return ! $this->isExpired() && $this->hasRemainingQuota();
    }
}
