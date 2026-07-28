<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsMessage extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['recipient'=>'encrypted','message'=>'encrypted','sent_at'=>'datetime']; }
    public function messageable() { return $this->morphTo(); }
}
