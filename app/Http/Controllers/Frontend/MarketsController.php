<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\MarketInstrument;
use App\Services\CustomerMarketAccounts;
use App\Services\TwelveDataMarketData;
use Illuminate\Http\Request;
use RuntimeException;

class MarketsController extends Controller
{
    private const FEATURED_FOREX_FLAGS = [
        'EUR/USD' => ['eu', 'us'],
        'USD/JPY' => ['us', 'jp'],
        'GBP/USD' => ['gb', 'us'],
        'AUD/USD' => ['au', 'us'],
    ];

    public function index(Request $request, TwelveDataMarketData $marketData, CustomerMarketAccounts $customerAccounts)
    {
        $isPreviewEnvironment = in_array((string) config('app.env'), ['local', 'testing'], true);
        $marketInstruments = collect();
        if ($isPreviewEnvironment) {
            $enabledForex = MarketInstrument::query()
                ->where('provider', 'twelve_data')
                ->where('available', true)
                ->where('enabled', true)
                ->whereIn('provider_symbol', array_keys(self::FEATURED_FOREX_FLAGS))
                ->get()
                ->keyBy('provider_symbol');

            $marketInstruments = collect([[
                'symbol' => 'XAU/USD',
                'display_symbol' => 'GOLD',
                'description' => 'Gold Spot / US Dollar',
                'category' => 'Popular',
                'icon' => 'gold',
                'base_flag' => null,
                'quote_flag' => null,
            ]])->concat(collect(self::FEATURED_FOREX_FLAGS)
                ->map(function (array $flags, string $symbol) use ($enabledForex) {
                    $instrument = $enabledForex->get($symbol);
                    if (!$instrument) {
                        return null;
                    }

                    return [
                        'symbol' => $instrument->provider_symbol,
                        'display_symbol' => str_replace('/', '', $instrument->provider_symbol),
                        'description' => $instrument->currency_group.' Forex Pair',
                        'category' => 'Forex',
                        'icon' => 'forex',
                        'base_flag' => $flags[0],
                        'quote_flag' => $flags[1],
                    ];
                })
                ->filter()
                ->values())->values();
        }

        $quotes = [];
        $marketDataWarning = null;
        if (!$isPreviewEnvironment) {
            $marketDataWarning = __('Market data preview is disabled outside local and test environments.');
        } elseif (empty(config('market_data.twelve_data.api_key'))) {
            $marketDataWarning = __('Market data preview is not configured. Add TWELVE_DATA_API_KEY to your local environment.');
        } elseif ($marketInstruments->isNotEmpty()) {
            try {
                $quotes = $marketData->quotesFor($marketInstruments->pluck('symbol')->all());
            } catch (RuntimeException $exception) {
                report($exception);
                $marketDataWarning = __('Market data could not be refreshed. Unavailable quotes are shown as such.');
            }
        }

        $marketAccounts = $customerAccounts->forUser((int) $request->user()->id);

        return view('customer_portal.user.markets', [
            'marketInstruments' => $marketInstruments,
            'quotes' => $quotes,
            'marketDataWarning' => $marketDataWarning,
            'marketAccounts' => $marketAccounts,
            'terminalUrl' => rtrim((string) env('TRADING_TERMINAL_URL'), '/'),
        ]);
    }
}
