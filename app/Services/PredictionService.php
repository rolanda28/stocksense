<?php

namespace App\Services;

use App\Exceptions\InsufficientDataException;
use App\Models\Prediction;
use App\Models\PredictionEvaluation;
use App\Models\Stock;
use App\Services\Ml\Engine;
use App\Services\Ml\Features;
use App\Services\Ml\PhpEngine;
use App\Services\Ml\PythonEngine;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PredictionService
{
    public function __construct(private SignalService $signals)
    {
    }

    public function engine(string $name): Engine
    {
        return match (strtolower($name)) {
            'php' => new PhpEngine(),
            'python' => new PythonEngine(),
            default => throw new InvalidArgumentException("Engine '{$name}' tidak dikenal. Gunakan 'php' atau 'python'."),
        };
    }

    /**
     * Mengambil data historis yang sudah dibersihkan (urut naik, tanpa duplikat tanggal,
     * tanpa harga <= 0).
     *
     * @return array<int, array{date:string, open:float, high:float, low:float, close:float, volume:int}>
     */
    public function loadSeries(Stock $stock): array
    {
        $rows = $stock->prices()
            ->orderBy('trading_date')
            ->get(['trading_date', 'open', 'high', 'low', 'close', 'volume']);

        $series = [];
        foreach ($rows as $row) {
            if ($row->close === null || $row->close <= 0) {
                continue;
            }
            $date = $row->trading_date->format('Y-m-d');
            $series[$date] = [
                'date' => $date,
                'open' => (float) $row->open,
                'high' => (float) $row->high,
                'low' => (float) $row->low,
                'close' => (float) $row->close,
                'volume' => (int) $row->volume,
            ];
        }

        return array_values($series);
    }

    /**
     * Menjalankan prediksi + backtest untuk satu saham dan menyimpan hasilnya.
     *
     * @return array{symbol:string, elapsed_ms:int, signal:?string, directional_accuracy:?float, evaluations:int}
     */
    public function runForStock(Stock $stock, Engine $engine): array
    {
        $series = $this->loadSeries($stock);
        $min = (int) config('stocksense.min_history');

        if (count($series) < $min) {
            throw new InsufficientDataException(
                "Data historis {$stock->symbol} hanya " . count($series) . " baris; minimal {$min} baris dibutuhkan."
            );
        }

        $started = microtime(true);

        $result = $engine->run(
            $series,
            (array) config('stocksense.horizons'),
            (int) config('stocksense.test_days')
        );

        if (empty($result['horizons'])) {
            throw new InsufficientDataException("Data {$stock->symbol} belum cukup untuk melatih model.");
        }

        $closes = array_column($series, 'close');
        $last = $series[count($series) - 1];
        $rsi = Features::rsi($closes, count($closes) - 1);
        $version = $engine->version();
        $primary = (int) config('stocksense.primary_horizon');

        $primarySignal = null;
        $primaryConfidence = null;
        $primaryEvalCount = 0;

        DB::transaction(function () use ($stock, $result, $last, $rsi, $version, $primary, &$primarySignal, &$primaryConfidence, &$primaryEvalCount) {
            foreach ($result['horizons'] as $h => $data) {
                $h = (int) $h;
                $rows = [];
                $hits = 0;
                $now = now();

                foreach ($data['evaluations'] as $e) {
                    $base = (float) $e['base_price'];
                    $pred = (float) $e['predicted_price'];
                    $actual = (float) $e['actual_price'];
                    $correct = ($pred > $base) === ($actual > $base);
                    $baselineCorrect = ((bool) ($e['baseline_up'] ?? false)) === ($actual > $base);
                    $hits += $correct ? 1 : 0;

                    $rows[] = [
                        'stock_id' => $stock->id,
                        'evaluation_date' => $e['evaluation_date'],
                        'horizon_days' => $h,
                        'base_price' => round($base, 2),
                        'actual_price' => round($actual, 2),
                        'predicted_price' => round($pred, 2),
                        'absolute_error' => round(abs($actual - $pred), 2),
                        'direction_correct' => $correct ? 1 : 0,
                        'baseline_error' => round(abs($actual - (float) ($e['baseline_price'] ?? $base)), 2),
                        'baseline_direction_correct' => $baselineCorrect ? 1 : 0,
                        'model_version' => $version,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                PredictionEvaluation::where('stock_id', $stock->id)
                    ->where('horizon_days', $h)
                    ->where('model_version', $version)
                    ->delete();

                foreach (array_chunk($rows, 200) as $chunk) {
                    PredictionEvaluation::insert($chunk);
                }

                // Confidence = akurasi arah (%) pada data uji saham ini. BUKAN probabilitas untung.
                $confidence = count($rows) > 0 ? round(100 * $hits / count($rows), 2) : null;
                $ret = (float) $data['predicted_return'];
                $signal = $this->signals->decide($ret, $rsi, $confidence);

                Prediction::updateOrCreate(
                    [
                        'stock_id' => $stock->id,
                        'prediction_date' => $last['date'],
                        'horizon_days' => $h,
                        'model_version' => $version,
                    ],
                    [
                        'target_date' => Carbon::parse($last['date'])->addWeekdays($h)->toDateString(),
                        'base_price' => round($last['close'], 2),
                        'predicted_price' => round($last['close'] * (1 + $ret), 2),
                        'predicted_return' => round($ret, 6),
                        'predicted_direction' => $ret > 0 ? 'naik' : 'turun',
                        'signal' => $signal,
                        'rsi' => round($rsi, 2),
                        'confidence_score' => $confidence,
                    ]
                );

                if ($h === $primary) {
                    $primarySignal = $signal;
                    $primaryConfidence = $confidence;
                    $primaryEvalCount = count($rows);
                }
            }
        });

        return [
            'symbol' => $stock->symbol,
            'elapsed_ms' => (int) round((microtime(true) - $started) * 1000),
            'signal' => $primarySignal,
            'directional_accuracy' => $primaryConfidence,
            'evaluations' => $primaryEvalCount,
        ];
    }

    /**
     * @param  Collection<int, PredictionEvaluation>  $evals
     * @return array{n:int, mae:?float, rmse:?float, directional_accuracy:?float, baseline_mae:?float, baseline_directional_accuracy:?float}
     */
    public static function metrics(Collection $evals): array
    {
        $n = $evals->count();

        if ($n === 0) {
            return [
                'n' => 0, 'mae' => null, 'rmse' => null, 'directional_accuracy' => null,
                'baseline_mae' => null, 'baseline_directional_accuracy' => null,
            ];
        }

        $rmse = sqrt($evals->avg(fn ($e) => ($e->actual_price - $e->predicted_price) ** 2));
        $hits = $evals->filter(fn ($e) => $e->direction_correct)->count();
        $baseHits = $evals->filter(fn ($e) => $e->baseline_direction_correct)->count();

        return [
            'n' => $n,
            'mae' => (float) $evals->avg('absolute_error'),
            'rmse' => (float) $rmse,
            'directional_accuracy' => 100 * $hits / $n,
            'baseline_mae' => (float) $evals->avg('baseline_error'),
            'baseline_directional_accuracy' => 100 * $baseHits / $n,
        ];
    }
}
