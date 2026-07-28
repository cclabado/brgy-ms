<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class FeeCollection extends Model
{
    use LogsActivity;
    protected $guarded = [];
    protected function casts(): array { return ['collected_at' => 'date', 'amount' => 'decimal:2']; }
    public function certificate() { return $this->belongsTo(Certificate::class); }
    public function businessPermit() { return $this->belongsTo(BusinessPermit::class); }
    public function collector() { return $this->belongsTo(User::class, 'collected_by'); }
    public function getActivitylogOptions(): LogOptions { return LogOptions::defaults()->logAll()->logOnlyDirty()->dontLogEmptyChanges(); }
}
