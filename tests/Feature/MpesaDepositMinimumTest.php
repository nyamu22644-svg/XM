<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MpesaDepositMinimumTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'services.payhero.basic_auth_token' => 'test-token',
            'services.payhero.channel_id' => 1,
            'services.payhero.callback_token' => 'test-callback',
            'services.payhero.credit_rate' => 100,
            'services.payhero.maximum_amount' => 250000,
        ]);
        DB::setDefaultConnection('sqlite');
        DB::purge('sqlite');
        Cache::flush();

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('val')->nullable();
            $table->string('type')->default('string');
            $table->timestamps();
        });

        Setting::add('payhero_minimum_amount', 2, 'int');
        $this->withoutMiddleware();
    }

    public function test_mpesa_initiation_enforces_the_saved_minimum_amount(): void
    {
        $this->postJson(route('user.deposit.mpesa.initiate'), [
            'account' => 1,
            'amount' => 1,
            'phone' => '0712345678',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        $minimumField = collect(config('setting.deposit_settings.elements'))
            ->firstWhere('name', 'payhero_minimum_amount');

        $this->assertSame(2100, $minimumField['value']);
        $this->assertSame('required|integer|min:1', $minimumField['rules']);
    }
}
