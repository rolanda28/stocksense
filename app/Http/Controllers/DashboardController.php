<?php

namespace App\Http\Controllers;

use App\Models\HistoricalPrice;
use App\Models\Prediction;
use App\Models\Stock;
use App\Services\PortfolioService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, PortfolioService $portfolios): View
    {
        $user = $request->user();
        $portfolio = $user->portfolio ?? $portfolios->createFor($user);
        $summary = $portfolios->summary($portfolio);

        $horizon = (int) config('stocksense.primary_horizon');
        $latestSignals = Prediction::latestForAll($horizon);

        $watched = $user->watchedStocks()->orderBy('symbol')->get();
        $chartStock = $watched->first() ?? Stock::orderBy('symbol')->first();

        return view('dashboard.index', [
            'stockCount' => Stock::count(),
            'watched' => $watched,
            'summary' => $summary,
            'txCount' => $portfolio->transactions()->count(),
            'latestSignals' => $latestSignals,
            'signalCounts' => $latestSignals->countBy('signal'),
            'horizon' => $horizon,
            'lastPriceDate' => HistoricalPrice::max('trading_date'),
            'chartStock' => $chartStock,
            'chartOptions' => $watched->isNotEmpty() ? $watched : Stock::orderBy('symbol')->get(),
            'sources' => HistoricalPrice::query()->distinct()->pluck('data_source'),
        ]);
    }
}
