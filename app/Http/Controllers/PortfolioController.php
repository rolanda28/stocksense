<?php

namespace App\Http\Controllers;

use App\Exceptions\TradeException;
use App\Http\Requests\TradeRequest;
use App\Models\Stock;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function __construct(private PortfolioService $service)
    {
    }

    public function index(Request $request): View
    {
        $portfolio = $this->portfolioOf($request);

        return view('portfolio.index', [
            'summary' => $this->service->summary($portfolio),
            'stocks' => Stock::orderBy('symbol')->get(),
            'lotSize' => (int) config('stocksense.lot_size', 100),
            'selectedId' => (int) Stock::where('symbol', strtoupper((string) $request->query('stock')))->value('id'),
            'recent' => $portfolio->transactions()->with('stock')->orderByDesc('transaction_date')->orderByDesc('id')->limit(5)->get(),
        ]);
    }

    public function buy(TradeRequest $request): RedirectResponse
    {
        return $this->trade($request, 'buy');
    }

    public function sell(TradeRequest $request): RedirectResponse
    {
        return $this->trade($request, 'sell');
    }

    public function history(Request $request): View
    {
        $portfolio = $this->portfolioOf($request);

        return view('portfolio.history', [
            'transactions' => $portfolio->transactions()
                ->with('stock')
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->paginate(15),
        ]);
    }

    private function trade(TradeRequest $request, string $type): RedirectResponse
    {
        $portfolio = $this->portfolioOf($request);
        $stock = Stock::findOrFail($request->integer('stock_id'));
        $lots = $request->integer('lots');
        $qty = $lots * (int) config('stocksense.lot_size', 100);

        try {
            $tx = $type === 'buy'
                ? $this->service->buy($portfolio, $stock, $qty)
                : $this->service->sell($portfolio, $stock, $qty);
        } catch (TradeException $e) {
            return redirect()->route('portfolio.index')
                ->withErrors(['lots' => $e->getMessage()])
                ->withInput();
        }

        $verb = $type === 'buy' ? 'Pembelian' : 'Penjualan';

        return redirect()->route('portfolio.index')->with(
            'success',
            "{$verb} {$lots} lot {$stock->symbol} berhasil. Total " .
            \App\Support\Fmt::rp($tx->total_amount) . ' (harga ' . \App\Support\Fmt::rp($tx->price) . ' per lembar).'
        );
    }

    /** Portofolio SELALU diambil dari pengguna yang sedang login (isolasi data). */
    private function portfolioOf(Request $request)
    {
        return $request->user()->portfolio ?? $this->service->createFor($request->user());
    }
}
