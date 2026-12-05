<?php

namespace Database\Seeders;

use App\Exceptions\InsufficientDataException;
use App\Models\Stock;
use App\Services\PredictionService;
use Illuminate\Database\Seeder;

/**
 * Menjalankan engine PHP (Ridge Regression) pada data yang ada.
 * Hasilnya adalah keluaran model yang benar-benar dihitung, bukan angka karangan.
 * Jika datanya demo, label DEMO-SYNTHETIC tampil di antarmuka.
 */
class PredictionSeeder extends Seeder
{
    public function run(PredictionService $service): void
    {
        $engine = $service->engine('php');

        foreach (Stock::orderBy('symbol')->get() as $stock) {
            try {
                $service->runForStock($stock, $engine);
            } catch (InsufficientDataException $e) {
                $this->command?->warn($e->getMessage());
            }
        }
    }
}
