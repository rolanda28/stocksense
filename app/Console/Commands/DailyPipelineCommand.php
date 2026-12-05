<?php

namespace App\Console\Commands;

use App\Exceptions\DataSourceException;
use App\Services\StockDataService;
use Illuminate\Console\Command;

class DailyPipelineCommand extends Command
{
    protected $signature = 'stocksense:daily {--engine=php : Engine prediksi: php atau python}';

    protected $description = 'Pipeline harian: impor CSV di storage/app/stocksense/import (jika ada), lalu jalankan prediksi';

    public function handle(StockDataService $data): int
    {
        $dir = storage_path('app/stocksense/import');
        $files = is_dir($dir) ? (glob($dir . DIRECTORY_SEPARATOR . '*.csv') ?: []) : [];

        foreach ($files as $file) {
            try {
                $r = $data->importCsv($file, null, 'CSV-IMPORT');
                $this->info("Impor {$r['symbol']}: {$r['imported']} baris.");
            } catch (DataSourceException $e) {
                $this->warn($e->getMessage());
            }
        }

        if (!$files) {
            $this->line('Tidak ada file CSV baru di folder impor; memakai data yang sudah ada.');
        }

        if (config('stocksense.auto_fetch')) {
            $this->call('stocksense:fetch');
        }

        return $this->call('stocksense:predict', ['--engine' => $this->option('engine')]);
    }
}
