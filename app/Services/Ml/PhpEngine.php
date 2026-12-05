<?php

namespace App\Services\Ml;

/**
 * Engine prediksi bawaan (PHP murni): Ridge Regression yang memprediksi
 * return h hari ke depan dari fitur teknikal.
 *
 * Pemisahan data berbasis waktu (walk-forward sederhana):
 *  - Data uji   : $testDays hari bursa terakhir (titik asal prediksi).
 *  - Data latih : hanya titik asal yang TARGET-nya sudah diketahui sebelum
 *                 data uji dimulai (i + h <= testStart - 1).
 *  - Model "live" dilatih ulang memakai seluruh data yang targetnya sudah diketahui.
 */
final class PhpEngine implements Engine
{
    public function name(): string
    {
        return 'Ridge Regression (PHP)';
    }

    public function version(): string
    {
        return 'php-ridge-v1';
    }

    public function run(array $series, array $horizons, int $testDays): array
    {
        $c = array_map(fn ($r) => (float) $r['close'], $series);
        $d = array_map(fn ($r) => (string) $r['date'], $series);
        $n = count($c);

        $features = [];
        for ($i = Features::WARMUP; $i < $n; $i++) {
            $features[$i] = Features::at($c, $i);
        }

        $lambda = (float) config('stocksense.ridge_lambda', 10.0);
        $testStart = $n - $testDays;

        $result = [
            'training_period' => $d[Features::WARMUP] . ' s.d. ' . $d[$n - 1],
            'horizons' => [],
        ];

        foreach ($horizons as $h) {
            $h = (int) $h;

            // Model live
            [$X, $y] = $this->dataset($c, $features, Features::WARMUP, $n - 1 - $h, $h);
            if (count($X) < 30) {
                continue;
            }
            $live = (new Ridge())->fit($X, $y, $lambda);
            $predictedReturn = max(-0.25, min(0.25, $live->predict($features[$n - 1])));

            // Backtest
            $evaluations = [];
            [$Xt, $yt] = $this->dataset($c, $features, Features::WARMUP, $testStart - 1 - $h, $h);
            if (count($Xt) >= 30) {
                $model = (new Ridge())->fit($Xt, $yt, $lambda);
                $from = max($testStart, Features::WARMUP);

                for ($i = $from; $i <= $n - 1 - $h; $i++) {
                    $ret = max(-0.25, min(0.25, $model->predict($features[$i])));

                    $evaluations[] = [
                        'evaluation_date' => $d[$i + $h],
                        'base_price' => $c[$i],
                        'predicted_price' => $c[$i] * (1 + $ret),
                        'actual_price' => $c[$i + $h],
                        // Baseline: harga naif (sama dengan hari ini) + arah mengikuti momentum 5 hari
                        'baseline_price' => $c[$i],
                        'baseline_up' => ($c[$i] / $c[$i - 5] - 1) > 0,
                    ];
                }
            }

            $result['horizons'][$h] = [
                'predicted_return' => $predictedReturn,
                'evaluations' => $evaluations,
            ];
        }

        return $result;
    }

    /**
     * @return array{0: float[][], 1: float[]}
     */
    private function dataset(array $c, array $features, int $from, int $to, int $h): array
    {
        $X = [];
        $y = [];
        for ($i = $from; $i <= $to; $i++) {
            $X[] = $features[$i];
            $y[] = $c[$i + $h] / $c[$i] - 1;
        }

        return [$X, $y];
    }
}
