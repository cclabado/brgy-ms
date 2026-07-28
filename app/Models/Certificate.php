<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Certificate extends Model
{
    use LogsActivity;
    protected $guarded = [];
    protected function casts(): array { return ['requested_at' => 'date', 'released_at' => 'date', 'amount' => 'decimal:2']; }
    public function resident() { return $this->belongsTo(Resident::class); }
    public function issuer() { return $this->belongsTo(User::class, 'issued_by'); }
    public function feeCollection() { return $this->hasOne(FeeCollection::class); }
    public function smsMessages() { return $this->morphMany(SmsMessage::class, 'messageable'); }
    public function getActivitylogOptions(): LogOptions { return LogOptions::defaults()->logAll()->logOnlyDirty()->dontLogEmptyChanges(); }

    protected static function booted(): void
    {
        static::creating(function (Certificate $certificate) {
            $certificate->verification_token ??= (string) Str::uuid();
            $certificate->document_category ??= in_array($certificate->type, ['Barangay Clearance', 'Business Clearance'], true) ? 'Clearance' : 'Certificate';
        });
    }
}
