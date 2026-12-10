<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TradingPlatformClient
{
    public function get(string $path, int $timeout = 15)
    {
        return $this->request('get', $path, [], null, $timeout);
    }

    public function post(string $path, array $payload, string $idempotencyKey)
    {
        return $this->request('post', $path, $payload, $idempotencyKey);
    }

    public function patch(string $path, array $payload, string $idempotencyKey)
    {
        return $this->request('patch', $path, $payload, $idempotencyKey);
    }

    public function createAccount(array $payload, string $idempotencyKey)
    {
        return $this->post('/v1/accounts', $payload, $idempotencyKey);
    }

    public function listAccountGroups(string $environment): array
    {
        $response = $this->get('/v1/account-groups?environment='.rawurlencode($environment));

        return is_array($response['data'] ?? null) ? $response['data'] : [];
    }

    public function listCustomerAccounts(string $crmCustomerRef): array
    {
        $response = $this->get('/v1/customers/'.rawurlencode($crmCustomerRef).'/accounts', 5);

        return is_array($response['data'] ?? null) ? $response['data'] : [];
    }

    public function postBalanceOperation(string $accountId, array $payload, string $idempotencyKey)
    {
        return $this->post('/v1/accounts/'.rawurlencode($accountId).'/balance-operations', $payload, $idempotencyKey);
    }

    public function resetAccountPassword(string $accountId, string $idempotencyKey)
    {
        return $this->post('/v1/accounts/'.rawurlencode($accountId).'/credentials/reset', [], $idempotencyKey);
    }

    public function resetInvestorPassword(string $accountId, string $idempotencyKey)
    {
        return $this->post(
            '/v1/accounts/'.rawurlencode($accountId).'/credentials/investor-password/reset',
            [],
            $idempotencyKey
        );
    }

    public function transferBetweenAccounts(string $sourceAccountId, array $payload, string $idempotencyKey)
    {
        return $this->post(
            '/v1/accounts/'.rawurlencode($sourceAccountId).'/transfers',
            $payload,
            $idempotencyKey
        );
    }

    public function configureAccount(string $accountId, array $payload, string $idempotencyKey)
    {
        return $this->patch('/v1/accounts/'.rawurlencode($accountId).'/configuration', $payload, $idempotencyKey);
    }

    private function request(string $method, string $path, array $payload = [], ?string $idempotencyKey = null, int $timeout = 15)
    {
        $base = rtrim((string) env('TRADING_PLATFORM_API_URL'), '/');
        $token = env('TRADING_PLATFORM_CRM_BEARER_TOKEN');
        if (!$base || !$token) {
            throw new RuntimeException('Trading platform API URL or CRM bearer token is not configured');
        }

        $request = Http::timeout($timeout)->acceptJson()->withToken($token);
        if ($idempotencyKey) {
            $request = $request->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }

        if ($method === 'post') {
            $response = $request->post($base.$path, $payload);
        } elseif ($method === 'patch') {
            $response = $request->patch($base.$path, $payload);
        } else {
            $response = $request->get($base.$path);
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'Trading platform request failed: '.($response->json('error.message') ?? 'HTTP '.$response->status())
            );
        }

        return $response->json();
    }
}
