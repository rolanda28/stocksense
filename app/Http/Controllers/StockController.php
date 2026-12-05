<?php

namespace App\Http\Controllers;

use App\Models\HistoricalPrice;
use App\Models\Stock;
use App\Services\SignalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $sector = $request->query('sector');

        $stocks = Stock::query()
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($w) use ($q) {
                    $w->where('symbol', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%");
                });
            })
            ->when($sector, fn ($builder) => $builder->where('sector', $sector))
            ->orderBy('symbol')
            ->paginate(10)
            ->withQueryString();

        return view('stocks.index', [
            'stocks' => $stocks,
            'q' => $q,
            'sector' => $sector,
            'sectors' => Stock::whereNotNull('sector')->distinct()->orderBy('sector')->pluck('sector'),
            'watchedIds' => $request->user()->watchlists()->pluck('stock_id')->all(),
            'sources' => HistoricalPrice::query()->distinct()->pluck('data_source'),
            'lastDate' => HistoricalPrice::max('trading_date'),
        ]);
    }

    public function show(Request $request, Stock $stock, SignalService $signals): View
    {
        $days = 120;
        $history = $stock->prices()->orderByDesc('trading_date')->limit($days)->get()->reverse()->values();

        $labels = $history->map(fn ($p) => $p->trading_date->format('d/m/y'))->all();
        $actual = $history->pluck('close')->all();
        $forecast = array_fill(0, count($labels), null);
        if (count($forecast) > 0) {
            $forecast[count($forecast) - 1] = end($actual);
        }

        $predictions = collect((array) config('stocksense.horizons'))
            ->map(fn ($h) => $stock->latestPrediction((int) $h))
            ->filter()
            ->values();

        foreach ($predictions as $p) {
            $labels[] = $p->target_date->format('d/m/y');
            $actual[] = null;
            $forecast[] = $p->predicted_price;
        }

        $primary = $stock->latestPrediction();

        return view('stocks.show', [
            'stock' => $stock,
            'latest' => $stock->latestPrice(),
            'change' => $stock->priceChange(),
            'recent' => $stock->prices()->orderByDesc('trading_date')->limit(7)->get(),
            'predictions' => $predictions,
            'primary' => $primary,
            'labels' => $labels,
            'actual' => $actual,
            'forecast' => $forecast,
            'inWatchlist' => $request->user()->watchlists()->where('stock_id', $stock->id)->exists(),
            'rules' => $signals->rules(),
        ]);
    }

    public function prices(Request $request, Stock $stock): JsonResponse
    {
        $days = max(10, min(500, (int) $request->query('days', 120)));
        $rows = $stock->prices()->orderByDesc('trading_date')->limit($days)->get()->reverse()->values();

        return response()->json([
            'symbol' => $stock->symbol,
            'labels' => $rows->map(fn ($p) => $p->trading_date->format('d/m/y'))->all(),
            'close' => $rows->pluck('close')->all(),
        ]);
    }
}
