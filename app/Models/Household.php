<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Household extends Model
{
    use HasFactory, LogsActivity;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['has_electricity' => 'boolean'];
    }

    public function members()
    {
        return $this->hasMany(Resident::class)->orderBy('last_name')->orderBy('first_name');
    }

    public function head()
    {
        return $this->belongsTo(Resident::class, 'head_resident_id');
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->head ? $this->head->last_name.' Household' : $this->household_no;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
