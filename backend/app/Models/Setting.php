<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const METHODS = ['COD', 'ABA Payroll', 'Wing', 'Bakong'];

    public static function paymentMethods(): array
    {
        $methods = json_decode(self::getValue('payment_methods', '[]'), true);

        return array_values(array_intersect(self::METHODS, is_array($methods) ? $methods : [])) ?: self::METHODS;
    }

    protected $fillable = ['key', 'value', 'group'];

    protected static function booted()
    {
        static::saved(function ($setting) {
            Cache::forget("setting.{$setting->key}");
        });

        static::deleted(function ($setting) {
            Cache::forget("setting.{$setting->key}");
        });
    }

    public static function getValue($key, $default = null)
    {
        return Cache::remember("setting.{$key}", 3600, function () use ($key, $default) {
            $setting = self::where('key', $key)->first();

            return $setting ? $setting->value : $default;
        });
    }
}
