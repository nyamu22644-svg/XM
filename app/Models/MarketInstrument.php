<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketInstrument extends Model
{
    protected $fillable = [
        'provider',
        'provider_symbol',
        'currency_group',
        'currency_base',
        'currency_quote',
        'enabled',
        'available',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'available' => 'boolean',
    ];
}
