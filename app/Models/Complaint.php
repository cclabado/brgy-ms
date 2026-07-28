<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Complaint extends Model
{
    use HasFactory, LogsActivity;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'complainant_contact' => 'encrypted',
            'filed_at' => 'date',
            'scheduled_at' => 'datetime',
        ];
    }

    public function complainant() { return $this->belongsTo(Resident::class, 'complainant_resident_id'); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function blotter() { return $this->belongsTo(Blotter::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logExcept(['complainant_contact'])->logOnlyDirty()->dontLogEmptyChanges();
    }
}
