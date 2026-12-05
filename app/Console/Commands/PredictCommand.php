<?php

namespace App\Console\Commands;

use App\Exceptions\EngineUnavailableException;
use App\Exceptions\InsufficientDataException;
use App\Models\Stock;
use App\Services\PredictionService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class PredictCommand extends Command
{
    protected $signature = 'stocksense:predict
        {--engine=php : Engine prediksi: php atau python}
        {--symbol= : Hanya satu kode saham}';

    protected $description = 'Jalankan prediksi, sinyal, dan backtest untuk saham';

    public function handle(PredictionService $service): int
    {
        try {
            $engine = $service->engine((string) $this->option('engine'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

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
        $skipped = 0;
        $maxMs = 0;

        foreach ($stocks as $stock) {
            try {
                $r = $service->runForStock($stock, $engine);
            } catch (InsufficientDataException $e) {
                $this->warn($e->getMessage());
                $skipped++;
                continue;
            } catch (EngineUnavailableException $e) {
                $this->error('Engine tidak tersedia: ' . $e->getMessage());

                return self::FAILURE;
            }

            $ok++;
            $maxMs = max($maxMs, $r['elapsed_ms']);
            $acc = $r['directional_accuracy'] !== null ? number_format($r['directional_accuracy'], 1) . '%' : '-';
            $this->line(sprintf('%-6s sinyal=%-6s akurasi arah uji=%-7s waktu=%d ms', $r['symbol'], $r['signal'], $acc, $r['elapsed_ms']));
        }

        $this->info("Selesai: {$ok} saham diproses, {$skipped} dilewati. Waktu terlama per saham: {$maxMs} ms (target <= 3000 ms).");

        return $ok > 0 ? self::SUCCESS : self::FAILURE;
    }
}
