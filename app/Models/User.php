<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'nip_nuptk',
        'school_name',
        'principal_name',
        'principal_nip',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_vip_lifetime' => 'boolean',
            'vip_expires_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function hasLocalPassword(): bool
    {
        return $this->password !== null && $this->password !== '';
    }

    public function isVip(): bool
    {
        if ((bool) $this->is_vip_lifetime) {
            return true;
        }

        return $this->vip_expires_at !== null && $this->vip_expires_at->isFuture();
    }

    /**
     * Determine whether the teacher can access Pro/VIP features (such as Zero-Config School Excel Templates).
     * When global VIP Mode is disabled (default introductory/beta period), returns true for ALL teachers.
     */
    public function canAccessProFeatures(): bool
    {
        if (! SystemSetting::isVipModeEnabled()) {
            return true;
        }

        return $this->isVip();
    }

    public function vipStatusLabel(): string
    {
        if ((bool) $this->is_vip_lifetime) {
            return 'VIP Selamanya';
        }

        if ($this->vip_expires_at !== null && $this->vip_expires_at->isFuture()) {
            return 'VIP Aktif (s.d. '.$this->vip_expires_at->format('d M Y').')';
        }

        return 'Akun Reguler (Gratis)';
    }

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function schoolExcelTemplates(): HasMany
    {
        return $this->hasMany(SchoolExcelTemplate::class);
    }
}
