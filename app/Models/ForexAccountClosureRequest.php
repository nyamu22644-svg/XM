<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForexAccountClosureRequest extends Model
{
    protected $fillable = [
        'user_id',
        'forex_account_id',
        'status',
        'reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function forexAccount()
    {
        return $this->belongsTo(ForexAccount::class);
    }
}
