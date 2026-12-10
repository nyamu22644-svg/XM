<?php

namespace Tests\Unit\Services;

use App\Models\ForexAccount;
use App\Models\Transaction;
use App\Services\TradingPlatformClient;
use App\Services\TradingPlatformDepositService;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class TradingPlatformDepositServiceTest extends TestCase
{
    public function test_it_credits_the_mapped_account_with_a_stable_idempotency_key(): void
    {
        $account = new ForexAccount();
        $account->forceFill([
            'trading_account_id' => 'platform-account-123',
            'currency' => 'usd',
        ]);
        $transaction = new Transaction();
        $transaction->forceFill([
            'tnx' => 'TRX1234567890',
            'final_amount' => '120.00',
        ]);

        $platform = Mockery::mock(TradingPlatformClient::class);
        $platform->shouldReceive('postBalanceOperation')
            ->once()
            ->with(
                'platform-account-123',
                Mockery::on(function (array $payload) {
                    return $payload['type'] === 'CREDIT'
                        && $payload['amount'] === '120.00'
                        && $payload['currency'] === 'USD'
                        && $payload['crmReference'] === 'TRX1234567890';
                }),
                hash('sha256', 'deposit:TRX1234567890')
            )
            ->andReturn(['id' => 'operation-123', 'status' => 'SUCCESS']);

        (new TradingPlatformDepositService($platform))->credit($account, $transaction);
    }

    public function test_it_does_not_accept_a_rejected_platform_operation(): void
    {
        $account = new ForexAccount();
        $account->forceFill([
            'trading_account_id' => 'platform-account-123',
            'currency' => 'USD',
        ]);
        $transaction = new Transaction();
        $transaction->forceFill(['tnx' => 'TRX1234567890', 'final_amount' => '120.00']);

        $platform = Mockery::mock(TradingPlatformClient::class);
        $platform->shouldReceive('postBalanceOperation')
            ->once()
            ->andReturn(['success' => false, 'status' => 'REJECTED']);

        $this->expectException(RuntimeException::class);

        (new TradingPlatformDepositService($platform))->credit($account, $transaction);
    }
}
