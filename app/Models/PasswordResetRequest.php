<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasswordResetRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'email',
        'full_name',
        'whatsapp_number',
        'verification_answer',
        'is_verified_match',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'is_verified_match' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * @param  Builder<PasswordResetRequest>  $query
     * @return Builder<PasswordResetRequest>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    /**
     * Normalize Indonesian WhatsApp number to international format without '+' (e.g. 628123456789).
     */
    public function normalizedWhatsappNumber(): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $this->whatsapp_number) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * Generate a ready-to-send WhatsApp click-to-chat URL containing the teacher's email and new password.
     */
    public function formattedWhatsappUrl(string $plainNewPassword): string
    {
        $waNumber = $this->normalizedWhatsappNumber();
        $displayName = $this->user?->name ?: $this->full_name;
        $accountEmail = $this->user?->email ?: $this->email;

        $message = "Assalamu'alaikum / Halo Bapak/Ibu {$displayName},\n\n"
            ."Permintaan reset kata sandi akun RekapNilai Guru Anda telah selesai diproses oleh Admin.\n\n"
            ."Detail Login Baru:\n"
            ."Email Akun: {$accountEmail}\n"
            ."Kata Sandi Baru: {$plainNewPassword}\n\n"
            ."Silakan masuk kembali ke aplikasi menggunakan kata sandi di atas, lalu segera ganti kata sandi Anda melalui menu Profil Guru demi keamanan akun.\n\n"
            ."Terima kasih,\nAdmin RekapNilai Guru";

        return 'https://wa.me/'.$waNumber.'?text='.rawurlencode($message);
    }
}
