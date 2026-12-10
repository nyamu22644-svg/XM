<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use LogicException;
use RuntimeException;

class TwelveDataMarketData
{
    private const QUOTE_BATCH_SIZE = 50;
    private const PRICE_PRECISION = [
        'XAU/USD' => 2,
        'EUR/USD' => 5,
        'USD/JPY' => 3,
        'GBP/USD' => 5,
        'AUD/USD' => 5,
    ];

    public function quotesFor(array $symbols): array
    {
        if (!in_array((string) config('app.env'), ['local', 'testing'], true)) {
            throw new LogicException('The Twelve Data Basic preview is restricted to local and test environments.');
        }

        $apiKey = trim((string) config('market_data.twelve_data.api_key'));
        if ($apiKey === '') {
            throw new RuntimeException('Twelve Data API key is not configured.');
        }

        $quotes = [];
        $missingSymbols = [];

        foreach (array_unique($symbols) as $symbol) {
            if (!is_string($symbol) || !preg_match('/^[A-Z]{3}\/[A-Z]{3}$/', $symbol)) {
                continue;
            }

            $cacheKey = 'market_data.twelve_data.daily-quote-v2.'.sha1($symbol);
            $cachedQuote = Cache::get($cacheKey);
            if (is_array($cachedQuote)) {
                $quotes[$symbol] = $cachedQuote;
            } else {
                $missingSymbols[$symbol] = $cacheKey;
            }
        }

        foreach (array_chunk($missingSymbols, self::QUOTE_BATCH_SIZE, true) as $batch) {
            $batchQuotes = $this->fetchQuotes($apiKey, array_keys($batch));
            foreach ($batch as $symbol => $cacheKey) {
                if (!isset($batchQuotes[$symbol])) {
                    continue;
                }

                $quotes[$symbol] = $batchQuotes[$symbol];
                Cache::put(
                    $cacheKey,
                    $batchQuotes[$symbol],
                    (int) config('market_data.twelve_data.cache_seconds', 900)
                );
            }
        }

        return $quotes;
    }

    private function fetchQuotes(string $apiKey, array $symbols): array
    {
        try {
            $response = Http::acceptJson()
                ->withHeaders(['Authorization' => 'apikey '.$apiKey])
                ->timeout(15)
                ->get(rtrim((string) config('market_data.twelve_data.base_url'), '/').'/quote', [
                    'symbol' => implode(',', $symbols),
                    'interval' => '1day',
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Twelve Data could not be reached.', 0, $exception);
        }

        if (!$response->successful()) {
            throw new RuntimeException('Twelve Data quote request failed with HTTP '.$response->status().'.');
        }

        $data = $response->json();
        if (!is_array($data) || ($data['status'] ?? null) === 'error') {
            throw new RuntimeException('Twelve Data returned an error for a quote request.');
        }

        $quotes = [];
        foreach ($symbols as $symbol) {
            $quote = isset($data['close'])
                ? (count($symbols) === 1 ? $data : null)
                : ($data[$symbol] ?? null);

            if (!is_array($quote)) {
                foreach ($data as $entry) {
                    if (is_array($entry) && ($entry['symbol'] ?? null) === $symbol) {
                        $quote = $entry;
                        break;
                    }
                }
            }

            if (is_array($quote) && isset($quote['close']) && is_numeric($quote['close'])) {
                $quotes[$symbol] = $this->normalizeQuote($quote, $symbol);
            }
        }

        return $quotes;
    }

    private function normalizeQuote(array $data, string $symbol): array
    {
        $price = (string) $data['close'];
        $precision = self::PRICE_PRECISION[$symbol]
            ?? (preg_match('/\.(\d+)$/', $price, $matches) ? strlen($matches[1]) : 0);

        return [
            'price' => (float) $price,
            'precision' => $precision,
            'percent_change' => isset($data['percent_change']) && is_numeric($data['percent_change'])
                ? (float) $data['percent_change']
                : null,
            'market_open' => is_bool($data['is_market_open'] ?? null) ? $data['is_market_open'] : null,
        ];
    }
}
