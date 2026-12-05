<?php

namespace App\Http\Controllers;

use App\Models\PredictionEvaluation;
use App\Models\Stock;
use App\Services\PredictionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EvaluationController extends Controller
{
    public function index(Request $request): View
    {
        $horizons = array_map('intval', (array) config('stocksense.horizons'));
        $horizon = (int) $request->query('horizon', config('stocksense.primary_horizon'));
        if (!in_array($horizon, $horizons, true)) {
            $horizon = (int) config('stocksense.primary_horizon');
        }

        $version = (string) $request->query('model', PredictionEvaluation::orderByDesc('id')->value('model_version') ?? '');

        $summary = collect();
        $overall = null;
        $selected = null;
        $metrics = null;
        $evals = collect();

        if ($version !== '') {
            $raw = PredictionEvaluation::query()
                ->selectRaw('stock_id, COUNT(*) as n, SUM(direction_correct) as hits, AVG(absolute_error) as mae, SUM(baseline_direction_correct) as base_hits, AVG(baseline_error) as base_mae')
                ->where('model_version', $version)
                ->where('horizon_days', $horizon)
                ->groupBy('stock_id')
                ->get();

            $stocks = Stock::whereIn('id', $raw->pluck('stock_id'))->get()->keyBy('id');
            $summary = $raw->map(fn ($r) => [
                'stock' => $stocks[$r->stock_id],
                'n' => (int) $r->n,
                'accuracy' => $r->n > 0 ? 100 * $r->hits / $r->n : null,
                'baseline_accuracy' => $r->n > 0 ? 100 * $r->base_hits / $r->n : null,
                'mae' => (float) $r->mae,
                'base_mae' => (float) $r->base_mae,
            ])->sortBy(fn ($r) => $r['stock']->symbol)->values();

            $totalN = $summary->sum('n');
            $overall = [
                'n' => $totalN,
                'accuracy' => $totalN > 0 ? 100 * $raw->sum('hits') / $totalN : null,
                'baseline_accuracy' => $totalN > 0 ? 100 * $raw->sum('base_hits') / $totalN : null,
                'stocks' => $summary->count(),
            ];

            $symbol = strtoupper((string) $request->query('symbol', ''));
            $selected = $symbol !== ''
                ? $stocks->firstWhere('symbol', $symbol)
                : $summary->first()['stock'] ?? null;

            if ($selected) {
                $evals = PredictionEvaluation::where('stock_id', $selected->id)
                    ->where('model_version', $version)
                    ->where('horizon_days', $horizon)
                    ->orderBy('evaluation_date')
                    ->get();
                $metrics = PredictionService::metrics($evals);
            }
        }

        return view('evaluation.index', [
            'version' => $version,
            'horizons' => $horizons,
            'horizon' => $horizon,
            'summary' => $summary,
            'overall' => $overall,
            'selected' => $selected,
            'metrics' => $metrics,
            'evals' => $evals,
            'target' => (float) config('stocksense.target_directional_accuracy'),
            'testDays' => (int) config('stocksense.test_days'),
        ]);
    }
}
