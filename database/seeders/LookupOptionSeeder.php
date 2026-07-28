<?php

namespace Database\Seeders;

use App\Models\LookupOption;
use Illuminate\Database\Seeder;

class LookupOptionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('lookups') as $groupKey => $group) {
            foreach ($group['options'] as $index => $value) {
                $option = LookupOption::firstOrCreate(
                    ['group_key' => $groupKey, 'value' => $value],
                    ['label' => $value, 'sort_order' => ($index + 1) * 10, 'is_active' => true, 'is_system' => (bool) ($group['system'] ?? false), 'price' => $group['default_prices'][$value] ?? null]
                );

                if (($group['priced'] ?? false) && is_null($option->price)) {
                    $option->update(['price' => $group['default_prices'][$value] ?? 0]);
                }
            }
        }
    }
}
