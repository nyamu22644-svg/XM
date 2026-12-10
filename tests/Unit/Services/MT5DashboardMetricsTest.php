<?php

namespace Tests\Unit\Services;

use App\Services\MT5DatabaseService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MT5DashboardMetricsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.mt5_db' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('mt5_db');
        Cache::flush();

        Schema::connection('mt5_db')->create('mt5_accounts', function (Blueprint $table) {
            $table->unsignedBigInteger('Login')->primary();
            $table->decimal('Balance', 16, 2);
            $table->decimal('Equity', 16, 2);
        });
    }

    public function test_it_reads_live_balance_and_equity_for_requested_accounts(): void
    {
        DB::connection('mt5_db')->table('mt5_accounts')->insert([
            ['Login' => 10000003, 'Balance' => 993, 'Equity' => 983.36],
            ['Login' => 10000004, 'Balance' => 250, 'Equity' => 253.25],
        ]);

        $metrics = app(MT5DatabaseService::class)->getAccountMetrics(['10000003', 'invalid']);

        $this->assertSame([
            '10000003' => ['balance' => 993.0, 'equity' => 983.36],
        ], $metrics);
    }
}
