<?php

namespace App\Console\Commands;

use App\Exceptions\DataSourceException;
use App\Services\StockDataService;
use Illuminate\Console\Command;

class ImportCsvCommand extends Command
{
    protected $signature = 'stocksense:import-csv
        {path : Lokasi file CSV (Date,Open,High,Low,Close,Volume)}
        {--symbol= : Kode saham (default: dari nama file, mis. BBCA.JK.csv -> BBCA)}
        {--source=CSV-IMPORT : Label sumber data yang disimpan}';

    protected $description = 'Impor data historis harga saham dari file CSV';

    public function handle(StockDataService $service): int
    {
        try {
            $r = $service->importCsv(
                (string) $this->argument('path'),
                $this->option('symbol') ?: null,
                (string) $this->option('source')
            );
        } catch (DataSourceException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Impor {$r['symbol']} selesai: {$r['imported']} baris masuk, {$r['skipped']} baris dilewati.");

        return self::SUCCESS;
    }
}
