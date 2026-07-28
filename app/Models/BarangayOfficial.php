<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class BarangayOfficial extends Model
{
    use HasFactory, LogsActivity;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['contact_number' => 'encrypted', 'term_start' => 'date', 'term_end' => 'date'];
    }

    public function resident() { return $this->belongsTo(Resident::class); }
    public function user() { return $this->belongsTo(User::class); }

    public function getInitialsAttribute(): string
    {
        return collect(preg_split('/\s+/', trim($this->full_name)))->filter()
            ->map(fn ($name) => mb_strtoupper(mb_substr($name, 0, 1)))->take(2)->implode('');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logExcept(['contact_number'])->logOnlyDirty()->dontLogEmptyChanges();
    }
}
