<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    /**
     * Retrieve a cached setting value by key.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember("setting_{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();
            if (!$setting) {
                return $default;
            }
            $val = $setting->value;
            // Check if JSON
            $decoded = json_decode($val, true);
            if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
                return $decoded;
            }
            if ($val === 'true') return true;
            if ($val === 'false') return false;
            return $val;
        });
    }

    /**
     * Set and cache a setting value.
     */
    public static function set(string $key, mixed $value, string $group = 'general'): static
    {
        $raw = is_array($value) || is_object($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
        $setting = static::updateOrCreate(
            ['key' => $key],
            ['value' => $raw, 'group' => $group]
        );
        Cache::forget("setting_{$key}");
        Cache::forget('all_settings_grouped');
        return $setting;
    }

    /**
     * Get all settings grouped by category.
     */
    public static function getGrouped(): array
    {
        return Cache::remember('all_settings_grouped', 3600, function () {
            $all = static::all();
            $grouped = [];
            foreach ($all as $item) {
                $val = $item->value;
                $decoded = json_decode($val, true);
                if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
                    $val = $decoded;
                } elseif ($val === 'true') {
                    $val = true;
                } elseif ($val === 'false') {
                    $val = false;
                }
                $grouped[$item->group][$item->key] = $val;
            }
            return $grouped;
        });
    }
}
