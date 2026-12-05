<?php

namespace App\Services\Ml;

use RuntimeException;

/**
 * Ridge Regression (regresi linear dengan regularisasi L2) murni PHP.
 * Fitur distandarkan memakai statistik data latih saja.
 */
final class Ridge
{
    /** @var float[] */
    private array $mean = [];

    /** @var float[] */
    private array $std = [];

    /** @var float[] */
    private array $weights = [];

    private float $yMean = 0.0;

    /**
     * @param  float[][]  $X
     * @param  float[]  $y
     */
    public function fit(array $X, array $y, float $lambda): self
    {
        $n = count($X);
        if ($n === 0 || $n !== count($y)) {
            throw new RuntimeException('Data latih kosong atau ukuran X dan y tidak sama.');
        }
        $p = count($X[0]);

        for ($j = 0; $j < $p; $j++) {
            $sum = 0.0;
            foreach ($X as $row) {
                $sum += $row[$j];
            }
            $m = $sum / $n;
            $var = 0.0;
            foreach ($X as $row) {
                $var += ($row[$j] - $m) ** 2;
            }
            $s = sqrt($var / $n);
            $this->mean[$j] = $m;
            $this->std[$j] = $s > 1e-12 ? $s : 1.0;
        }

        $this->yMean = array_sum($y) / $n;

        $A = array_fill(0, $p, array_fill(0, $p, 0.0));
        $b = array_fill(0, $p, 0.0);

        foreach ($X as $r => $row) {
            $z = $this->standardize($row);
            $yc = $y[$r] - $this->yMean;
            for ($a = 0; $a < $p; $a++) {
                $b[$a] += $z[$a] * $yc;
                for ($c = 0; $c < $p; $c++) {
                    $A[$a][$c] += $z[$a] * $z[$c];
                }
            }
        }

        for ($a = 0; $a < $p; $a++) {
            $A[$a][$a] += $lambda;
        }

        $this->weights = self::solve($A, $b);

        return $this;
    }

    /**
     * @param  float[]  $x
     */
    public function predict(array $x): float
    {
        $z = $this->standardize($x);
        $out = $this->yMean;
        foreach ($z as $j => $v) {
            $out += $this->weights[$j] * $v;
        }

        return $out;
    }

    /**
     * @return float[]
     */
    private function standardize(array $x): array
    {
        $z = [];
        foreach ($x as $j => $v) {
            $z[$j] = ($v - $this->mean[$j]) / $this->std[$j];
        }

        return $z;
    }

    /**
     * Eliminasi Gauss dengan partial pivoting.
     *
     * @param  float[][]  $A
     * @param  float[]  $b
     * @return float[]
     */
    private static function solve(array $A, array $b): array
    {
        $n = count($b);

        for ($col = 0; $col < $n; $col++) {
            $pivot = $col;
            for ($r = $col + 1; $r < $n; $r++) {
                if (abs($A[$r][$col]) > abs($A[$pivot][$col])) {
                    $pivot = $r;
                }
            }

            if (abs($A[$pivot][$col]) < 1e-12) {
                throw new RuntimeException('Matriks singular, model tidak dapat dilatih.');
            }

            if ($pivot !== $col) {
                [$A[$col], $A[$pivot]] = [$A[$pivot], $A[$col]];
                [$b[$col], $b[$pivot]] = [$b[$pivot], $b[$col]];
            }

            for ($r = $col + 1; $r < $n; $r++) {
                $factor = $A[$r][$col] / $A[$col][$col];
                for ($c = $col; $c < $n; $c++) {
                    $A[$r][$c] -= $factor * $A[$col][$c];
                }
                $b[$r] -= $factor * $b[$col];
            }
        }

        $x = array_fill(0, $n, 0.0);
        for ($r = $n - 1; $r >= 0; $r--) {
            $sum = $b[$r];
            for ($c = $r + 1; $c < $n; $c++) {
                $sum -= $A[$r][$c] * $x[$c];
            }
            $x[$r] = $sum / $A[$r][$r];
        }

        return $x;
    }
}
