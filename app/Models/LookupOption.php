<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class LookupOption extends Model
{
    use LogsActivity;

    protected $guarded = [];
    protected function casts(): array { return ['is_active' => 'boolean', 'is_system' => 'boolean', 'price' => 'decimal:2']; }
    public function getActivitylogOptions(): LogOptions { return LogOptions::defaults()->logAll()->logOnlyDirty()->dontLogEmptyChanges(); }
}
