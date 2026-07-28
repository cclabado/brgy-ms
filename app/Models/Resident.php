<?php

namespace App\Models;

use App\Casts\EncryptedBoolean;
use App\Casts\EncryptedDate;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Resident extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['birth_date' => EncryptedDate::class, 'contact_number' => 'encrypted', 'is_voter' => 'boolean', 'is_senior' => EncryptedBoolean::class, 'is_pwd' => EncryptedBoolean::class];
    }

    public function certificates() { return $this->hasMany(Certificate::class); }
    public function household() { return $this->belongsTo(Household::class); }
    public function healthProfile() { return $this->hasOne(HealthProfile::class); }
    public function nutritionRecords() { return $this->hasMany(NutritionRecord::class); }
    public function getFullNameAttribute(): string
    {
        return collect([$this->first_name, $this->middle_name, $this->last_name])
            ->filter(fn ($name) => filled($name))
            ->implode(' ');
    }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontLogEmptyChanges()
            ->useAttributeRawValues(['birth_date','contact_number','is_senior','is_pwd']);
    }
}
