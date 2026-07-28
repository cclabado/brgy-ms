<?php

namespace App\Support;

use App\Models\LookupOption;
use Illuminate\Support\Collection;

class LookupLibrary
{
    private static array $cache = [];

    public static function options(string $group): Collection
    {
        return self::$cache[$group] ??= LookupOption::where('group_key', $group)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('label')->get(['value', 'label', 'price']);
    }

    public static function values(string $group): array
    {
        return self::options($group)->pluck('value')->all();
    }

    public static function default(string $group): ?string
    {
        return self::options($group)->first()?->value;
    }

    public static function price(string $group, ?string $value, float $fallback = 0): float
    {
        if (! $value) return $fallback;

        $price = self::options($group)->firstWhere('value', $value)?->price;

        return is_null($price) ? $fallback : (float) $price;
    }

    public static function flush(): void
    {
        self::$cache = [];
    }
}
