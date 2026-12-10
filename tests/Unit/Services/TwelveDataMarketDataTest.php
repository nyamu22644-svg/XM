<?php

namespace Tests\Unit\Services;

use App\Services\TwelveDataMarketData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use LogicException;
use Tests\TestCase;

class TwelveDataMarketDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config([
            'app.env' => 'testing',
            'market_data.twelve_data.api_key' => 'local-preview-key',
            'market_data.twelve_data.base_url' => 'https://api.twelvedata.com',
        ]);
    }

    public function test_it_normalizes_a_quote_and_keeps_the_api_key_out_of_the_url(): void
    {
        Http::fake([
            'https://api.twelvedata.com/quote*' => Http::response([
                'symbol' => 'USD/JPY',
                'close' => '160.684',
                'percent_change' => '-0.11',
                'is_market_open' => false,
            ]),
        ]);

        $quotes = app(TwelveDataMarketData::class)->quotesFor(['USD/JPY']);

        $this->assertSame([
            'price' => 160.684,
            'precision' => 3,
            'percent_change' => -0.11,
            'market_open' => false,
        ], $quotes['USD/JPY']);

        Http::assertSent(function ($request) {
            return parse_url($request->url(), PHP_URL_PATH) === '/quote'
                && parse_url($request->url(), PHP_URL_HOST) === 'api.twelvedata.com'
                && $request->hasHeader('Authorization', 'apikey local-preview-key')
                && $request['symbol'] === 'USD/JPY'
                && $request['interval'] === '1day'
                && !str_contains($request->url(), 'local-preview-key');
        });
    }

    public function test_it_uses_the_gold_display_precision(): void
    {
        Http::fake([
            'https://api.twelvedata.com/quote*' => Http::response([
                'symbol' => 'XAU/USD',
                'close' => '3790.53227',
                'percent_change' => '0.25',
            ]),
        ]);

        $quotes = app(TwelveDataMarketData::class)->quotesFor(['XAU/USD']);

        $this->assertSame(2, $quotes['XAU/USD']['precision']);
    }

    public function test_it_does_not_reuse_cached_intraday_quotes_for_daily_changes(): void
    {
        Cache::put('market_data.twelve_data.quote.'.sha1('EUR/USD'), [
            'price' => 1.0,
            'precision' => 2,
            'percent_change' => 0.0,
            'market_open' => true,
        ], 900);
        Http::fake([
            'https://api.twelvedata.com/quote*' => Http::response([
                'symbol' => 'EUR/USD',
                'close' => '1.08264',
                'percent_change' => '-0.03',
            ]),
        ]);

        $quotes = app(TwelveDataMarketData::class)->quotesFor(['EUR/USD']);

        $this->assertSame(1.08264, $quotes['EUR/USD']['price']);
        Http::assertSentCount(1);
    }

    public function test_it_rejects_use_outside_local_and_test_environments(): void
    {
        config(['app.env' => 'production']);

        $this->expectException(LogicException::class);
        app(TwelveDataMarketData::class)->quotesFor(['USDJPY']);
    }

    public function test_it_caches_successful_quotes(): void
    {
        Http::fake([
            'https://api.twelvedata.com/quote*' => Http::response([
                'close' => '1.08420',
                'percent_change' => '0.08',
                'is_market_open' => true,
            ]),
        ]);

        $service = app(TwelveDataMarketData::class);
        $service->quotesFor(['EUR/USD']);
        $service->quotesFor(['EUR/USD']);

        Http::assertSentCount(1);
    }

    public function test_it_batches_uncached_pair_quotes_and_caches_each_result(): void
    {
        Http::fake([
            'https://api.twelvedata.com/quote*' => Http::response([
                'EUR/USD' => [
                    'symbol' => 'EUR/USD',
                    'close' => '1.08420',
                    'percent_change' => '0.08',
                    'is_market_open' => true,
                ],
                'USD/JPY' => [
                    'symbol' => 'USD/JPY',
                    'close' => '150.25',
                    'percent_change' => '-0.12',
                    'is_market_open' => true,
                ],
            ]),
        ]);

        $service = app(TwelveDataMarketData::class);
        $quotes = $service->quotesFor(['EUR/USD', 'USD/JPY']);

        $this->assertSame(1.0842, $quotes['EUR/USD']['price']);
        $this->assertSame(5, $quotes['EUR/USD']['precision']);
        $this->assertSame(150.25, $quotes['USD/JPY']['price']);

        $service->quotesFor(['EUR/USD', 'USD/JPY']);
        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            return parse_url($request->url(), PHP_URL_PATH) === '/quote'
                && $request['symbol'] === 'EUR/USD,USD/JPY'
                && $request->hasHeader('Authorization', 'apikey local-preview-key')
                && !str_contains($request->url(), 'local-preview-key');
        });
    }
}
