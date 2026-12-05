<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

final class Fmt
{
    public static function rp($value, int $decimals = 0): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return 'Rp ' . number_format((float) $value, $decimals, ',', '.');
    }

    public static function num($value, int $decimals = 0): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return number_format((float) $value, $decimals, ',', '.');
    }

    public static function pct($value, int $decimals = 2, bool $sign = true): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $text = number_format((float) $value, $decimals, ',', '.');

        return (($sign && (float) $value > 0) ? '+' : '') . $text . '%';
    }

    /** Jumlah lembar -> lot (1 lot = 100 lembar). */
    public static function lot($shares): string
    {
        $lot = ((float) $shares) / max(1, (int) config('stocksense.lot_size', 100));

        return number_format($lot, fmod($lot, 1.0) == 0.0 ? 0 : 2, ',', '.');
    }

    public static function date($value): string
    {
        if (!$value) {
            return '-';
        }

        $date = $value instanceof CarbonInterface ? $value : Carbon::parse($value);

        return $date->translatedFormat('d M Y');
    }
}
