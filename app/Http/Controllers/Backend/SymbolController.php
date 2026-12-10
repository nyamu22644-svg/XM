<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\SymbolService;
use App\Exports\SymbolsExport;
use App\Models\MarketInstrument;
use App\Services\TwelveDataMarketCatalog;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
class SymbolController extends Controller
{
    protected $symbolService;

    public function __construct(
        SymbolService $symbolService,
        private readonly TwelveDataMarketCatalog $marketCatalog
    )
    {
        $this->symbolService = $symbolService;
    }

    public function index(Request $request)
    {
        $query = MarketInstrument::query()
            ->where('provider', 'twelve_data')
            ->where('available', true)
            ->select(
                'id',
                'provider_symbol as Symbol',
                'currency_group as CurrencyGroup',
                'currency_base as CurrencyBase',
                'currency_quote as CurrencyQuote',
                'enabled as status'
            );

        if ($request->filled('global_search')) {
            $searchTerm = '%' . $request->global_search . '%';
            $query->where(function ($query) use ($searchTerm) {
                $query->where('provider_symbol', 'LIKE', $searchTerm)
                    ->orWhere('currency_group', 'LIKE', $searchTerm)
                    ->orWhere('currency_base', 'LIKE', $searchTerm)
                    ->orWhere('currency_quote', 'LIKE', $searchTerm);
            });
        }

        if ($request->filled('currency_group')) {
            $query->where('currency_group', 'LIKE', '%' . $request->currency_group . '%');
        }

        if ($request->filled('currency_base')) {
            $query->where('currency_base', 'LIKE', '%' . $request->currency_base . '%');
        }

        if ($request->filled('currency_quote')) {
            $query->where('currency_quote', 'LIKE', '%' . $request->currency_quote . '%');
        }

        if ($request->filled('status')) {
            $query->where('enabled', $request->status === '1');
        }

        $symbols = $query->orderBy('provider_symbol')->paginate(50)->appends($request->query());

        if ($request->ajax()) {
            return response()->json([
                'table' => view('backend.symbols.include.__symbols_table', compact('symbols'))->render(),
                'pagination' => view('backend.symbols.include.__pagination', compact('symbols'))->render()
            ]);
        }

        return view('backend.symbols.all', compact('symbols'));
    }

    public function syncProviderCatalog()
    {
        try {
            $count = $this->marketCatalog->sync();
            return redirect()->route('admin.symbols.index')
                ->with('catalog_sync_success', "Synchronized {$count} Twelve Data forex pairs.");
        } catch (\LogicException|\RuntimeException $exception) {
            report($exception);
            return redirect()->route('admin.symbols.index')
                ->with('catalog_sync_error', $exception->getMessage());
        }
    }

    public function updateStatus(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:market_instruments,id',
            'status' => 'required|boolean',
        ]);

        $result = $this->symbolService->setEnabled((int) $validated['id'], (bool) $validated['status']);
        return response()->json(['success' => $result['success'], 'message' => $result['message']]);
    }

    public function enableAll()
    {
        $result = $this->symbolService->enableAllMarketInstruments();
        return response()->json(['success' => $result['success'], 'message' => $result['message']]);
    }
    
    public function export(Request $request)
    {
        try {
            return Excel::download(
                new SymbolsExport($request), 
                'symbols_export_' . now()->format('Y-m-d_H-i-s') . '.xlsx'
            );
        } catch (\Exception $e) {
            \Log::error('Export failed: ' . $e->getMessage());
            return back()->with('error', 'Export failed. Please try again.');
        }
    }
}

