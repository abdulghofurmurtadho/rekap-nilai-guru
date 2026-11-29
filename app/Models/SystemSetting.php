<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemSetting extends Model
{
    public const KEY_VIP_MODE_ENABLED = 'vip_mode_enabled';

    public const KEY_ALLOW_PUBLIC_REGISTRATION = 'allow_public_registration';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return $default;
            }

            $setting = static::query()->where('key', $key)->first();

            return $setting ? $setting->value : $default;
        } catch (Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Default is FALSE (Nonaktif / Masa Perkenalan — Semua Fitur Gratis untuk Semua Guru).
     */
    public static function isVipModeEnabled(): bool
    {
        $val = static::getValue(self::KEY_VIP_MODE_ENABLED, '0');

        return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
    }

    public static function setVipModeEnabled(bool $enabled): void
    {
        static::setValue(self::KEY_VIP_MODE_ENABLED, $enabled ? '1' : '0');
    }

    /**
     * Default is TRUE (Pendaftaran Guru Mandiri Terbuka).
     */
    public static function isPublicRegistrationAllowed(): bool
    {
        $val = static::getValue(self::KEY_ALLOW_PUBLIC_REGISTRATION, '1');

        return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
    }

    public static function setPublicRegistrationAllowed(bool $allowed): void
    {
        static::setValue(self::KEY_ALLOW_PUBLIC_REGISTRATION, $allowed ? '1' : '0');
    }
}
