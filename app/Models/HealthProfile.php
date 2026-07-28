<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class HealthProfile extends Model
{
    use LogsActivity;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['blood_type'=>'encrypted','medical_conditions'=>'encrypted','allergies'=>'encrypted','pregnancy_status'=>'encrypted','immunization_status'=>'encrypted','medical_notes'=>'encrypted','last_checkup_at'=>'date'];
    }
    public function resident() { return $this->belongsTo(Resident::class); }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontLogEmptyChanges()
            ->useAttributeRawValues(['blood_type','medical_conditions','allergies','pregnancy_status','immunization_status','medical_notes']);
    }
}
