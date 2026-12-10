<?php

namespace Tests\Unit\Services;

use App\Services\BonusService;
use App\Services\ForexApiService;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use RuntimeException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\TestCase;

class BonusServiceTest extends TestCase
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
        ]);
        DB::setDefaultConnection('sqlite');
        DB::purge('sqlite');

        Schema::create('forex_schemas', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_cent_account')->default(false);
        });

        Schema::create('forex_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('forex_schema_id')->nullable();
            $table->string('login');
            $table->string('account_type')->default('real');
            $table->softDeletes();
        });
    }

    public function test_manual_bonus_operation_fails_when_the_provider_rejects_it(): void
    {
        $forexApi = Mockery::mock(ForexApiService::class)->makePartial();
        $forexApi->shouldReceive('bonusOperation')
            ->once()
            ->andReturn(['success' => false, 'messages' => 'Rejected']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Forex bonus operation failed');

        (new BonusService($forexApi))->addOrSubtractBonusToAccount('forex', '12345678', '10.00', 'test', 'add');
    }

    public function test_subtraction_checks_the_scaled_cent_account_amount_against_live_credit(): void
    {
        DB::table('forex_schemas')->insert(['id' => 1, 'is_cent_account' => true]);
        DB::table('forex_accounts')->insert([
            'user_id' => 1,
            'forex_schema_id' => 1,
            'login' => '12345678',
            'account_type' => 'real',
        ]);

        $forexApi = Mockery::mock(ForexApiService::class)->makePartial();
        $forexApi->shouldReceive('getBalance')
            ->once()
            ->andReturn(['success' => true, 'result' => ['credit' => '350.00']]);
        $forexApi->shouldNotReceive('bonusOperation');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('exceeds the available account credit');

        (new BonusService($forexApi))->addOrSubtractBonusToAccount(
            'forex',
            '12345678',
            BigDecimal::of('4.00'),
            'test',
            'subtract',
            true
        );
    }

    public function test_automatic_cent_account_bonus_removal_caps_at_available_credit(): void
    {
        DB::table('forex_schemas')->insert(['id' => 1, 'is_cent_account' => true]);
        DB::table('forex_accounts')->insert([
            'user_id' => 1,
            'forex_schema_id' => 1,
            'login' => '12345678',
            'account_type' => 'real',
        ]);

        $forexApi = Mockery::mock(ForexApiService::class)->makePartial();
        $forexApi->shouldReceive('getBalance')
            ->once()
            ->andReturn(['success' => true, 'result' => ['credit' => '350.00']]);
        $forexApi->shouldReceive('bonusOperation')
            ->once()
            ->with(Mockery::on(function (array $data) {
                return $data['Amount'] === 350.0 && $data['type'] === 2;
            }))
            ->andReturn(['success' => true, 'result' => ['responseCode' => '10009']]);

        (new BonusService($forexApi))->addOrSubtractBonusToAccount(
            'forex',
            '12345678',
            '4.00',
            'test',
            'subtract'
        );
    }

    public function test_manual_bonus_cannot_target_another_users_account(): void
    {
        DB::table('forex_accounts')->insert([
            'user_id' => 2,
            'forex_schema_id' => null,
            'login' => '87654321',
            'account_type' => 'real',
        ]);

        $forexApi = Mockery::mock(ForexApiService::class)->makePartial();
        $forexApi->shouldNotReceive('bonusOperation');
        $user = new User();
        $user->id = 1;

        $this->expectException(ModelNotFoundException::class);

        (new BonusService($forexApi))->addBonus(
            request()->merge([
                'bonus_type' => 'add',
                'amount' => '10.00',
                'target_id' => '87654321',
                'target_type' => 'forex',
                'comment' => 'test',
            ]),
            $user
        );
    }
}
