<?php

namespace App\Console\Commands;

use App\Exceptions\DataSourceException;
use App\Models\Stock;
use App\Services\StockDataService;
use Illuminate\Console\Command;

class FetchDataCommand extends Command
{
    protected $signature = 'stocksense:fetch
        {--symbol= : Hanya satu kode saham}
        {--range= : Rentang Yahoo (mis. 6mo, 1y, 2y, 5y). Default dari config}';

    protected $description = 'Ambil data harga harian terbaru langsung dari Yahoo Finance (saham BEI, akhiran .JK)';

    public function handle(StockDataService $service): int
    {
        $query = Stock::query()->orderBy('symbol');
        if ($symbol = $this->option('symbol')) {
            $query->where('symbol', strtoupper((string) $symbol));
        }
        $stocks = $query->get();

        if ($stocks->isEmpty()) {
            $this->warn('Tidak ada saham yang diproses.');

            return self::FAILURE;
        }

        $ok = 0;
        $failed = 0;

        foreach ($stocks as $stock) {
            try {
                $r = $service->fetchFromYahoo($stock, $this->option('range') ?: null);
                $this->line(sprintf('%-6s %d baris masuk, %d dilewati, %d baris demo dihapus', $r['symbol'], $r['imported'], $r['skipped'], $r['removed_demo']));
                $ok++;
            } catch (DataSourceException $e) {
                $this->warn($e->getMessage());
                $failed++;
            }

            usleep(300000); // jeda sopan antar permintaan
        }

        $this->info("Selesai: {$ok} berhasil, {$failed} gagal.");

        return $ok > 0 ? self::SUCCESS : self::FAILURE;
    }
}
