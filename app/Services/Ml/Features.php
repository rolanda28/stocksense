<?php

namespace App\Services\Ml;

/**
 * Fitur teknikal. Semua fitur pada indeks i HANYA memakai data indeks <= i,
 * sehingga tidak ada kebocoran data masa depan.
 */
final class Features
{
    /** Indeks minimal agar semua fitur dapat dihitung. */
    public const WARMUP = 20;

    /**
     * @param  float[]  $c  harga penutupan, urut tanggal naik
     * @return float[]|null
     */
    public static function at(array $c, int $i): ?array
    {
        if ($i < self::WARMUP || $i >= count($c)) {
            return null;
        }

        $returns = [];
        for ($k = $i - 9; $k <= $i; $k++) {
            $returns[] = $c[$k] / $c[$k - 1] - 1;
        }
        $mean = array_sum($returns) / 10;
        $variance = 0.0;
        foreach ($returns as $r) {
            $variance += ($r - $mean) ** 2;
        }
        $volatility = sqrt($variance / 10);

        $sma5 = array_sum(array_slice($c, $i - 4, 5)) / 5;
        $sma20 = array_sum(array_slice($c, $i - 19, 20)) / 20;

        return [
            $c[$i] / $c[$i - 1] - 1,        // return 1 hari
            $c[$i] / $c[$i - 5] - 1,        // return 5 hari
            $c[$i] / $c[$i - 10] - 1,       // return 10 hari
            $c[$i] / $sma5 - 1,             // jarak ke SMA5
            $c[$i] / $sma20 - 1,            // jarak ke SMA20
            self::rsi($c, $i) / 100 - 0.5,  // RSI14 (dipusatkan)
            $volatility,                    // volatilitas 10 hari
        ];
    }

    /**
     * RSI sederhana (rata-rata biasa, bukan Wilder smoothing) periode $n.
     */
    public static function rsi(array $c, int $i, int $n = 14): float
    {
        $gain = 0.0;
        $loss = 0.0;

        for ($k = $i - $n + 1; $k <= $i; $k++) {
            $d = $c[$k] - $c[$k - 1];
            if ($d > 0) {
                $gain += $d;
            } else {
                $loss -= $d;
            }
        }

        if ($gain == 0.0 && $loss == 0.0) {
            return 50.0;
        }
        if ($loss == 0.0) {
            return 100.0;
        }

        return 100 - 100 / (1 + $gain / $loss);
    }
}
