<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayHeroStkClient
{
    public function isConfigured(): bool
    {
        return filled(config('services.payhero.basic_auth_token'))
            && filled(config('services.payhero.channel_id'))
            && filled(config('services.payhero.callback_token'));
    }

    public function initiate(int $amount, string $phoneNumber, string $externalReference, string $customerName, string $callbackUrl): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('M-Pesa deposits are not configured.');
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('services.payhero.base_url'), '/'))
                ->acceptJson()
                ->asJson()
                ->withToken((string) config('services.payhero.basic_auth_token'), 'Basic')
                ->timeout(20)
                ->post('/api/v2/payments', [
                    'amount' => $amount,
                    'phone_number' => $phoneNumber,
                    'channel_id' => (int) config('services.payhero.channel_id'),
                    'provider' => 'm-pesa',
                    'external_reference' => $externalReference,
                    'customer_name' => $customerName,
                    'callback_url' => $callbackUrl,
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('We could not start the M-Pesa request. Please try again.', 0, $exception);
        }

        if (!$response->successful() || !$response->json('success')) {
            throw new RuntimeException((string) ($response->json('message') ?: 'We could not start the M-Pesa request. Please try again.'));
        }

        return $response->json();
    }

    public function status(string $reference): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('M-Pesa deposits are not configured.');
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('services.payhero.base_url'), '/'))
                ->acceptJson()
                ->withToken((string) config('services.payhero.basic_auth_token'), 'Basic')
                ->timeout(20)
                ->get('/api/v2/transaction-status', ['reference' => $reference]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Unable to confirm the payment status.', 0, $exception);
        }

        if (!$response->successful()) {
            throw new RuntimeException('Unable to confirm the payment status.');
        }

        return $response->json();
    }
}
