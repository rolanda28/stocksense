<?php

namespace App\Services;

use App\Exceptions\DataSourceException;
use App\Models\HistoricalPrice;
use App\Models\Stock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class StockDataService
{
    /**
     * Impor data historis dari CSV bergaya Yahoo Finance
     * (kolom: Date, Open, High, Low, Close, Volume; kolom lain diabaikan).
     *
     * @return array{symbol:string, imported:int, skipped:int}
     */
    public function importCsv(string $path, ?string $symbol = null, string $source = 'CSV-IMPORT'): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new DataSourceException("File CSV tidak ditemukan atau tidak dapat dibaca: {$path}");
        }

        if (!$symbol) {
            $name = pathinfo($path, PATHINFO_FILENAME);
            $symbol = preg_replace('/\.JK$/i', '', $name);
        }
        $symbol = strtoupper(trim($symbol));

        $stock = Stock::where('symbol', $symbol)->first();
        if (!$stock) {
            throw new DataSourceException("Saham {$symbol} belum terdaftar di tabel stocks.");
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new DataSourceException("Tidak dapat membuka file: {$path}");
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '\\');
            if (!$header) {
                throw new DataSourceException('File CSV kosong atau header tidak terbaca.');
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $map = array_flip(array_map(fn ($h) => strtolower(trim((string) $h)), $header));

            foreach (['date', 'open', 'high', 'low', 'close'] as $col) {
                if (!isset($map[$col])) {
                    throw new DataSourceException("Kolom '{$col}' tidak ditemukan pada header CSV.");
                }
            }

            $imported = 0;
            $skipped = 0;
            $batch = [];

            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $parsed = $this->parseRow($row, $map, $stock->id, $source);
                if ($parsed === null) {
                    $skipped++;
                    continue;
                }
                $batch[] = $parsed;
                $imported++;

                if (count($batch) >= 500) {
                    $this->flush($batch);
                    $batch = [];
                }
            }

            if ($batch) {
                $this->flush($batch);
            }
        } finally {
            fclose($handle);
        }

        return ['symbol' => $symbol, 'imported' => $imported, 'skipped' => $skipped];
    }


    /**
     * Mengambil data harian langsung dari Yahoo Finance (endpoint chart v8, tanpa API key).
     * Endpoint ini TIDAK resmi: formatnya bisa berubah dan dapat dibatasi sewaktu-waktu.
     * Bila berhasil, data demo sintetis milik saham tersebut dihapus agar deret harga tidak tercampur.
     *
     * @return array{symbol:string, imported:int, skipped:int, removed_demo:int}
     */
    public function fetchFromYahoo(Stock $stock, ?string $range = null): array
    {
        $range = $range ?: (string) config('stocksense.yahoo_range', '2y');
        $url = 'https://query1.finance.yahoo.com/v8/finance/chart/' . urlencode($stock->symbol . '.JK');

        try {
            $response = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (StockSense Capstone)'])
                ->timeout(20)
                ->acceptJson()
                ->get($url, ['range' => $range, 'interval' => '1d', 'events' => 'history']);
        } catch (Throwable $e) {
            throw new DataSourceException("Tidak dapat terhubung ke Yahoo Finance untuk {$stock->symbol}: " . $e->getMessage(), 0, $e);
        }

        if (!$response->successful()) {
            throw new DataSourceException("Yahoo Finance menolak permintaan {$stock->symbol} (HTTP {$response->status()}).");
        }

        $result = $response->json('chart.result.0');
        if (!is_array($result) || empty($result['timestamp'])) {
            $msg = $response->json('chart.error.description') ?: 'data kosong';
            throw new DataSourceException("Yahoo Finance tidak mengembalikan data {$stock->symbol}: {$msg}");
        }

        $quote = $result['indicators']['quote'][0] ?? [];
        $offset = (int) ($result['meta']['gmtoffset'] ?? 25200);
        $rows = [];
        $skipped = 0;

        foreach ($result['timestamp'] as $i => $ts) {
            $o = $quote['open'][$i] ?? null;
            $h = $quote['high'][$i] ?? null;
            $l = $quote['low'][$i] ?? null;
            $c = $quote['close'][$i] ?? null;

            if (!is_numeric($o) || !is_numeric($h) || !is_numeric($l) || !is_numeric($c)
                || $c <= 0 || $o <= 0 || $h < $l) {
                $skipped++;
                continue;
            }

            $date = Carbon::createFromTimestampUTC((int) $ts + $offset)->toDateString();
            $rows[$date] = [
                'stock_id' => $stock->id,
                'trading_date' => $date,
                'open' => round((float) $o, 2),
                'high' => round((float) $h, 2),
                'low' => round((float) $l, 2),
                'close' => round((float) $c, 2),
                'volume' => max(0, (int) ($quote['volume'][$i] ?? 0)),
                'data_source' => config('stocksense.live_label'),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if (!$rows) {
            throw new DataSourceException("Yahoo Finance tidak memberikan baris harga yang valid untuk {$stock->symbol}.");
        }

        $removed = 0;
        DB::transaction(function () use ($stock, $rows, &$removed) {
            $removed = HistoricalPrice::where('stock_id', $stock->id)
                ->where('data_source', config('stocksense.demo_label'))
                ->delete();

            foreach (array_chunk(array_values($rows), 200) as $chunk) {
                $this->flush($chunk);
            }
        });

        return ['symbol' => $stock->symbol, 'imported' => count($rows), 'skipped' => $skipped, 'removed_demo' => $removed];
    }

    private function parseRow(array $row, array $map, int $stockId, string $source): ?array
    {
        try {
            $get = fn (string $col) => $row[$map[$col]] ?? null;

            $date = Carbon::parse((string) $get('date'))->toDateString();
            $open = $get('open');
            $high = $get('high');
            $low = $get('low');
            $close = $get('close');

            foreach ([$open, $high, $low, $close] as $v) {
                if ($v === null || !is_numeric($v)) {
                    return null;
                }
            }

            $open = (float) $open;
            $high = (float) $high;
            $low = (float) $low;
            $close = (float) $close;

            if ($close <= 0 || $open <= 0 || $high < $low) {
                return null;
            }

            $volume = isset($map['volume']) && is_numeric($row[$map['volume']] ?? null)
                ? (int) $row[$map['volume']]
                : 0;

            return [
                'stock_id' => $stockId,
                'trading_date' => $date,
                'open' => round($open, 2),
                'high' => round($high, 2),
                'low' => round($low, 2),
                'close' => round($close, 2),
                'volume' => max(0, $volume),
                'data_source' => $source,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    private function flush(array $batch): void
    {
        HistoricalPrice::upsert(
            $batch,
            ['stock_id', 'trading_date'],
            ['open', 'high', 'low', 'close', 'volume', 'data_source', 'updated_at']
        );
    }

    /**
     * Membuat data harga SINTETIS (random walk berbenih tetap) untuk mode demo.
     * Bukan harga pasar. Setiap baris diberi data_source = DEMO-SYNTHETIC.
     */
    public function generateDemo(Stock $stock, float $startPrice, int $days, int $baseVolume = 5000000): int
    {
        mt_srand(crc32($stock->symbol));

        $gauss = function (): float {
            $u = max(1e-9, mt_rand() / mt_getrandmax());
            $v = mt_rand() / mt_getrandmax();

            return sqrt(-2 * log($u)) * cos(2 * M_PI * $v);
        };

        $end = Carbon::today();
        while ($end->isWeekend()) {
            $end->subDay();
        }

        $dates = [];
        $cursor = $end->copy();
        while (count($dates) < $days) {
            if (!$cursor->isWeekend()) {
                $dates[] = $cursor->toDateString();
            }
            $cursor->subDay();
        }
        $dates = array_reverse($dates);

        $close = $startPrice;
        $prevReturn = 0.0;
        $vol = 0.016;
        $rows = [];

        foreach ($dates as $date) {
            $open = max(1.0, round($close * (1 + 0.002 * $gauss()), 0));

            // Return harian: drift kecil + sedikit autokorelasi + noise
            $ret = 0.0003 + 0.12 * $prevReturn + $vol * $gauss();
            $ret = max(-0.07, min(0.07, $ret));
            $prevReturn = $ret;

            $close = max(1.0, round($close * (1 + $ret), 0));
            $high = round(max($open, $close) * (1 + abs($gauss()) * 0.006), 0);
            $low = round(min($open, $close) * (1 - abs($gauss()) * 0.006), 0);
            $high = max($high, $open, $close);
            $low = max(1.0, min($low, $open, $close));

            $rows[] = [
                'stock_id' => $stock->id,
                'trading_date' => $date,
                'open' => $open,
                'high' => $high,
                'low' => $low,
                'close' => $close,
                'volume' => (int) ($baseVolume * (0.6 + 0.8 * (mt_rand() / mt_getrandmax()))),
                'data_source' => config('stocksense.demo_label'),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            $this->flush($chunk);
        }

        return count($rows);
    }
}
