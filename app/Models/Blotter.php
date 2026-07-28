<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Blotter extends Model
{
    use LogsActivity;
    protected $guarded = [];
    protected function casts(): array { return ['incident_date' => 'date', 'hearing_date' => 'date']; }
    public function getActivitylogOptions(): LogOptions { return LogOptions::defaults()->logAll()->logOnlyDirty()->dontLogEmptyChanges(); }
}
