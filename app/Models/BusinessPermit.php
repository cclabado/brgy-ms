<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class BusinessPermit extends Model
{
    use HasFactory, LogsActivity;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'owner_contact' => 'encrypted', 'application_date' => 'date', 'inspection_date' => 'date',
            'valid_from' => 'date', 'valid_until' => 'date', 'capital_investment' => 'decimal:2',
            'fee_amount' => 'decimal:2', 'verified_at' => 'datetime',
        ];
    }

    public function owner() { return $this->belongsTo(Resident::class, 'owner_resident_id'); }
    public function processor() { return $this->belongsTo(User::class, 'processed_by'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
    public function feeCollection() { return $this->hasOne(FeeCollection::class); }
    public function smsMessages() { return $this->morphMany(SmsMessage::class, 'messageable'); }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logExcept(['owner_contact'])->logOnlyDirty()->dontLogEmptyChanges();
    }

    protected static function booted(): void
    {
        static::creating(fn (BusinessPermit $permit) => $permit->verification_token ??= (string) Str::uuid());
    }
}
