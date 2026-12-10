<?php

namespace App\Exports;

use App\Models\MarketInstrument;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\Exportable;

class SymbolsExport implements FromCollection, WithHeadings, WithMapping
{
    use Exportable;

    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        $query = MarketInstrument::query()
            ->where('provider', 'twelve_data')
            ->where('available', true)
            ->select(
                'provider_symbol as Symbol',
                'currency_group as CurrencyGroup',
                'currency_base as CurrencyBase',
                'currency_quote as CurrencyQuote',
                'enabled as status'
            );

        if ($this->request->filled('global_search')) {
            $searchTerm = '%' . $this->request->global_search . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('provider_symbol', 'LIKE', $searchTerm)
                    ->orWhere('currency_group', 'LIKE', $searchTerm)
                    ->orWhere('currency_base', 'LIKE', $searchTerm)
                    ->orWhere('currency_quote', 'LIKE', $searchTerm);
            });
        }

        if ($this->request->filled('currency_group')) {
            $query->where('currency_group', 'LIKE', '%' . $this->request->currency_group . '%');
        }

        if ($this->request->filled('currency_base')) {
            $query->where('currency_base', 'LIKE', '%' . $this->request->currency_base . '%');
        }

        if ($this->request->filled('currency_quote')) {
            $query->where('currency_quote', 'LIKE', '%' . $this->request->currency_quote . '%');
        }

        if ($this->request->filled('status')) {
            $query->where('enabled', $this->request->status === '1');
        }

        return $query->orderBy('provider_symbol')->get();
    }
    public function headings(): array
    {
        return [
            'Symbol',
            'Currency Group',
            'Base Currency',
            'Quote Currency',
            'Status'
        ];
    }

    public function map($symbol): array
    {
        return [
            $symbol->Symbol,
            $symbol->CurrencyGroup,
            $symbol->CurrencyBase,
            $symbol->CurrencyQuote,
            $symbol->status ? 'Enabled' : 'Disabled'
        ];
    }
}