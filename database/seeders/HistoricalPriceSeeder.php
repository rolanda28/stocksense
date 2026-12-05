<?php

namespace Database\Seeders;

use App\Models\Stock;
use App\Services\StockDataService;
use Illuminate\Database\Seeder;

/**
 * Mengisi data harga SINTETIS (demo) agar aplikasi dapat dicoba tanpa internet.
 * Seluruh baris ditandai data_source = DEMO-SYNTHETIC dan BUKAN harga pasar aktual.
 * Ganti dengan data asli lewat: php artisan stocksense:import-csv <file.csv>
 */
class HistoricalPriceSeeder extends Seeder
{
    public function run(StockDataService $service): void
    {
        $days = (int) config('stocksense.demo_days');

        foreach (StockSeeder::STOCKS as [$symbol, , , $start]) {
            $stock = Stock::where('symbol', $symbol)->first();
            if (!$stock) {
                continue;
            }

            // Jangan menimpa data yang sudah ada (mis. hasil impor data asli).
            if ($stock->prices()->exists()) {
                continue;
            }

            $count = $service->generateDemo($stock, (float) $start, $days);
            $this->command?->info("{$symbol}: {$count} baris data demo dibuat.");
        }
    }
}
