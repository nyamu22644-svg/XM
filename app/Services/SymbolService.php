<?php

namespace App\Services;

use App\Models\MarketInstrument;

class SymbolService
{
    public function setEnabled(int $instrumentId, bool $enabled): array
    {
        $instrument = MarketInstrument::where('provider', 'twelve_data')->find($instrumentId);
        if (!$instrument || !$instrument->available) {
            return ['success' => false, 'message' => 'Provider instrument is not available'];
        }

        $instrument->enabled = $enabled;
        $instrument->save();

        return ['success' => true, 'message' => 'Forex instrument status updated successfully'];
    }

    public function enableAllMarketInstruments(): array
    {
        $availableInstruments = MarketInstrument::where('provider', 'twelve_data')
            ->where('available', true);

        if (!$availableInstruments->exists()) {
            return ['success' => false, 'message' => 'Sync the Twelve Data forex catalog before enabling instruments'];
        }

        $availableInstruments->update(['enabled' => true]);

        return ['success' => true, 'message' => 'All available Twelve Data forex instruments enabled'];
    }
}
