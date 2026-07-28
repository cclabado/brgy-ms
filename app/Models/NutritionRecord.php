<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class NutritionRecord extends Model
{
    use LogsActivity;
    protected $guarded = [];
    protected function casts(): array { return ['measured_at'=>'date','classification'=>'encrypted','notes'=>'encrypted','weight_kg'=>'decimal:2','height_cm'=>'decimal:2','bmi'=>'decimal:2']; }
    public function resident() { return $this->belongsTo(Resident::class); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontLogEmptyChanges()
            ->useAttributeRawValues(['classification','notes']);
    }
}
