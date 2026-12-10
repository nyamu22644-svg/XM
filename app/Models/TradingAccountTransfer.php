<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TradingAccountTransfer extends Model
{
    protected $fillable = [
        'user_id',
        'source_forex_account_id',
        'destination_forex_account_id',
        'amount',
        'currency',
        'idempotency_key',
        'status',
        'trading_transfer_id',
        'posted_at',
    ];

    protected $casts = [
        'amount' => 'decimal:12',
        'posted_at' => 'datetime',
    ];

    public function sourceAccount()
    {
        return $this->belongsTo(ForexAccount::class, 'source_forex_account_id');
    }

    public function destinationAccount()
    {
        return $this->belongsTo(ForexAccount::class, 'destination_forex_account_id');
    }
}
