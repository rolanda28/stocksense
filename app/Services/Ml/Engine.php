<?php

namespace App\Services\Ml;

interface Engine
{
    public function name(): string;

    /** Identitas versi unik, disimpan di kolom model_version. */
    public function version(): string;

    /**
     * @param  array<int, array{date:string, open:float, high:float, low:float, close:float, volume:int}>  $series  urut tanggal naik
     * @param  int[]  $horizons
     * @return array{training_period:string, horizons: array<int, array{predicted_return: float, evaluations: array<int, array<string, mixed>>}>}
     */
    public function run(array $series, array $horizons, int $testDays): array;
}
