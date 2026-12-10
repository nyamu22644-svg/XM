<?php

namespace Tests\Unit\Services;

use App\Exports\SymbolsExport;
use App\Http\Controllers\Backend\SymbolController;
use App\Models\MarketInstrument;
use App\Services\SymbolService;
use App\Services\TwelveDataMarketCatalog;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProviderMarketCatalogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.env' => 'testing',
            'market_data.twelve_data.api_key' => 'catalog-preview-key',
            'market_data.twelve_data.base_url' => 'https://api.twelvedata.com',
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::setDefaultConnection('sqlite');
        DB::purge('sqlite');

        Schema::connection('sqlite')->create('market_instruments', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->string('provider_symbol');
            $table->string('currency_group');
            $table->string('currency_base');
            $table->string('currency_quote');
            $table->boolean('enabled')->default(false);
            $table->boolean('available')->default(true);
            $table->timestamps();
            $table->unique(['provider', 'provider_symbol']);
        });
    }

    public function test_it_syncs_provider_pairs_and_updates_availability_without_disabling_existing_choices(): void
    {
        MarketInstrument::create([
            'provider' => 'twelve_data',
            'provider_symbol' => 'EUR/USD',
            'currency_group' => 'Major',
            'currency_base' => 'EUR',
            'currency_quote' => 'USD',
            'enabled' => true,
            'available' => true,
        ]);

        Http::fake([
            'https://api.twelvedata.com/forex_pairs*' => Http::response([
                'count' => 2,
                'data' => [
                    [
                        'symbol' => 'EUR/USD',
                        'currency_group' => 'Major',
                        'currency_base' => 'EUR',
                        'currency_quote' => 'USD',
                    ],
                    [
                        'symbol' => 'USD/JPY',
                        'currency_group' => 'Major',
                        'currency_base' => 'USD',
                        'currency_quote' => 'Japanese Yen',
                    ],
                ],
                'status' => 'ok',
            ]),
        ]);

        $count = app(TwelveDataMarketCatalog::class)->sync();

        $this->assertSame(2, $count);
        $this->assertSame(2, MarketInstrument::where('available', true)->count());
        $this->assertTrue(MarketInstrument::where('provider_symbol', 'EUR/USD')->firstOrFail()->enabled);
        $this->assertSame(
            'Japanese Yen',
            MarketInstrument::where('provider_symbol', 'USD/JPY')->firstOrFail()->currency_quote
        );
        Http::assertSent(function ($request) {
            return parse_url($request->url(), PHP_URL_PATH) === '/forex_pairs'
                && $request->hasHeader('Authorization', 'apikey catalog-preview-key');
        });
    }

    public function test_it_retries_temporary_connection_failures_when_syncing(): void
    {
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;

            if ($attempts === 1) {
                throw new ConnectionException('DNS lookup timed out.');
            }

            return Http::response([
                'count' => 1,
                'data' => [[
                    'symbol' => 'EUR/USD',
                    'currency_group' => 'Major',
                    'currency_base' => 'Euro',
                    'currency_quote' => 'US Dollar',
                ]],
                'status' => 'ok',
            ]);
        });

        $count = app(TwelveDataMarketCatalog::class)->sync();

        $this->assertSame(1, $count);
        $this->assertSame(2, $attempts);
    }

    public function test_admin_listing_and_enable_all_use_the_synced_catalog(): void
    {
        MarketInstrument::create([
            'provider' => 'twelve_data',
            'provider_symbol' => 'EUR/USD',
            'currency_group' => 'Major',
            'currency_base' => 'EUR',
            'currency_quote' => 'USD',
            'enabled' => false,
            'available' => true,
        ]);

        $view = app(SymbolController::class)->index(Request::create('/clinic/symbols'));
        $symbols = $view->getData()['symbols'];

        $this->assertSame(1, $symbols->total());
        $this->assertSame('EUR/USD', $symbols->items()[0]->Symbol);

        $result = app(SymbolService::class)->enableAllMarketInstruments();

        $this->assertTrue($result['success']);
        $this->assertTrue(MarketInstrument::firstOrFail()->enabled);
    }

    public function test_toggle_and_export_use_provider_catalog_fields(): void
    {
        $instrument = MarketInstrument::create([
            'provider' => 'twelve_data',
            'provider_symbol' => 'USD/JPY',
            'currency_group' => 'Major',
            'currency_base' => 'USD',
            'currency_quote' => 'JPY',
            'enabled' => false,
            'available' => true,
        ]);

        $result = app(SymbolService::class)->setEnabled($instrument->id, true);
        $this->assertTrue($result['success']);
        $this->assertTrue($instrument->fresh()->enabled);

        $export = new SymbolsExport(Request::create('/clinic/symbols/export', 'POST'));
        $rows = $export->collection();

        $this->assertSame('USD/JPY', $rows->first()->Symbol);
        $this->assertSame('Major', $rows->first()->CurrencyGroup);
        $this->assertSame('Enabled', $export->map($rows->first())[4]);
    }

    public function test_catalog_sync_is_limited_to_local_and_test_environments(): void
    {
        config(['app.env' => 'production']);

        $this->expectException(\LogicException::class);
        app(TwelveDataMarketCatalog::class)->sync();
    }
}
