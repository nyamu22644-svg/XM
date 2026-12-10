<?php

namespace App\Services;

use App\Models\MarketInstrument;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use LogicException;
use RuntimeException;

class TwelveDataMarketCatalog
{
    private const PAGE_SIZE = 1000;

    public function sync(): int
    {
        if (!in_array((string) config('app.env'), ['local', 'testing'], true)) {
            throw new LogicException('The Twelve Data Basic catalog preview is restricted to local and test environments.');
        }

        $apiKey = trim((string) config('market_data.twelve_data.api_key'));
        if ($apiKey === '') {
            throw new RuntimeException('Twelve Data API key is not configured.');
        }

        $catalog = [];
        $page = 1;
        $count = null;

        do {
            $response = $this->fetchPage($apiKey, $page);
            $data = $response['data'] ?? null;
            if (!is_array($data)) {
                throw new RuntimeException('Twelve Data returned an invalid forex catalog.');
            }

            $count = isset($response['count']) && is_numeric($response['count'])
                ? (int) $response['count']
                : count($data);

            foreach ($data as $instrument) {
                if (!is_array($instrument)
                    || !isset($instrument['symbol'], $instrument['currency_group'], $instrument['currency_base'], $instrument['currency_quote'])
                    || !is_string($instrument['symbol'])
                    || !is_string($instrument['currency_group'])
                    || !is_string($instrument['currency_base'])
                    || !is_string($instrument['currency_quote'])) {
                    throw new RuntimeException('Twelve Data returned an incomplete forex catalog entry.');
                }

                $catalog[$instrument['symbol']] = [
                    'provider' => 'twelve_data',
                    'provider_symbol' => $instrument['symbol'],
                    'currency_group' => $instrument['currency_group'],
                    'currency_base' => $instrument['currency_base'],
                    'currency_quote' => $instrument['currency_quote'],
                    'available' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $page++;
        } while (($page - 1) * self::PAGE_SIZE < $count);

        if ($catalog === []) {
            throw new RuntimeException('Twelve Data returned no forex instruments.');
        }

        DB::transaction(function () use ($catalog) {
            MarketInstrument::where('provider', 'twelve_data')->update(['available' => false]);

            foreach (array_chunk(array_values($catalog), 500) as $instruments) {
                DB::table('market_instruments')->upsert(
                    $instruments,
                    ['provider', 'provider_symbol'],
                    ['currency_group', 'currency_base', 'currency_quote', 'available', 'updated_at']
                );
            }
        });

        return count($catalog);
    }

    private function fetchPage(string $apiKey, int $page): array
    {
        try {
            $response = Http::acceptJson()
                ->withHeaders(['Authorization' => 'apikey '.$apiKey])
                ->retry(2, 250, fn ($exception) => $exception instanceof ConnectionException, false)
                ->timeout(15)
                ->get(rtrim((string) config('market_data.twelve_data.base_url'), '/').'/forex_pairs', [
                    'outputsize' => self::PAGE_SIZE,
                    'page' => $page,
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Twelve Data could not be reached while loading the forex catalog.', 0, $exception);
        }

        if (!$response->successful()) {
            throw new RuntimeException('Twelve Data forex catalog request failed with HTTP '.$response->status().'.');
        }

        $data = $response->json();
        if (!is_array($data) || ($data['status'] ?? null) === 'error') {
            throw new RuntimeException('Twelve Data returned an error for the forex catalog.');
        }

        return $data;
    }
}
