<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use App\Services\SignalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PredictionController extends Controller
{
    public function index(Request $request, SignalService $signals): View
    {
        $horizons = array_map('intval', (array) config('stocksense.horizons'));
        $primary = (int) config('stocksense.primary_horizon');

        $byHorizon = [];
        foreach ($horizons as $h) {
            $byHorizon[$h] = Prediction::latestForAll($h)->keyBy('stock_id');
        }

        $rows = $byHorizon[$primary] ?? collect();
        $filter = $request->query('signal');
        if (in_array($filter, ['Beli', 'Jual', 'Tahan'], true)) {
            $rows = $rows->where('signal', $filter)->values();
        }

        return view('predictions.index', [
            'rows' => $rows->sortBy(fn ($p) => $p->stock->symbol)->values(),
            'byHorizon' => $byHorizon,
            'horizons' => $horizons,
            'primary' => $primary,
            'filter' => $filter,
            'rules' => $signals->rules(),
        ]);
    }
}
