<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemSetting extends Model
{
    public const KEY_VIP_MODE_ENABLED = 'vip_mode_enabled';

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
}
