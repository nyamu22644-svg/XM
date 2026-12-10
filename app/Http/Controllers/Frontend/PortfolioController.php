<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\CustomerMarketAccounts;

class PortfolioController extends Controller
{
    public function index(CustomerMarketAccounts $customerAccounts)
    {
        return view('customer_portal.user.trades', [
            'marketAccounts' => $customerAccounts->forUser((int) auth()->id()),
            'terminalUrl' => rtrim((string) env('TRADING_TERMINAL_URL'), '/'),
        ]);
    }
}
