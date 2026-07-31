<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;

class OpenAiCredentialStore
{
    public const SETTING_KEY = 'openai.api_key';

    public function key(): ?string
    {
        try {
            $stored = SystemSetting::where('key', self::SETTING_KEY)->first()?->value;
        } catch (DecryptException) {
            return null;
        }

        return filled($stored) ? $stored : config('services.openai.key');
    }

    public function configured(): bool
    {
        return filled($this->key());
    }

    public function status(): array
    {
        $setting = SystemSetting::where('key', self::SETTING_KEY)->with('updater')->first();
        if ($setting) {
            try {
                $key = $setting->value;
            } catch (DecryptException) {
                return ['configured' => false, 'source' => 'Invalid encrypted value', 'hint' => null, 'stored' => true, 'updatedAt' => $setting->updated_at, 'updatedBy' => $setting->updater?->name];
            }

            if (filled($key)) {
                return ['configured' => true, 'source' => 'Admin-managed database setting', 'hint' => '••••'.substr($key, -4), 'stored' => true, 'updatedAt' => $setting->updated_at, 'updatedBy' => $setting->updater?->name];
            }
        }

        $fallback = config('services.openai.key');
        return [
            'configured' => filled($fallback),
            'source' => filled($fallback) ? 'Server environment fallback' : 'Not configured',
            'hint' => filled($fallback) ? '••••'.substr($fallback, -4) : null,
            'stored' => false, 'updatedAt' => null, 'updatedBy' => null,
        ];
    }

    public function store(string $key, User $user): void
    {
        SystemSetting::updateOrCreate(['key' => self::SETTING_KEY], ['value' => $key, 'updated_by' => $user->getKey()]);
    }

    public function remove(): void
    {
        SystemSetting::where('key', self::SETTING_KEY)->delete();
    }
}
