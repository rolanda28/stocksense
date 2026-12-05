<?php

namespace Tests\Feature;

use App\Exceptions\DataSourceException;
use App\Models\HistoricalPrice;
use App\Services\StockDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\MakesMarketData;
use Tests\TestCase;

class LiveDataTest extends TestCase
{
    use MakesMarketData;
    use RefreshDatabase;

    private function payload(int $n): array
    {
        $ts = $o = $h = $l = $c = $v = [];
        for ($i = 0; $i < $n; $i++) {
            $ts[] = 1735689600 + $i * 86400;
            $o[] = 1000 + $i;
            $h[] = 1010 + $i;
            $l[] = 990 + $i;
            $c[] = 1005 + $i;
            $v[] = 1000000;
        }

        return ['chart' => ['error' => null, 'result' => [[
            'meta' => ['gmtoffset' => 25200],
            'timestamp' => $ts,
            'indicators' => ['quote' => [['open' => $o, 'high' => $h, 'low' => $l, 'close' => $c, 'volume' => $v]]],
        ]]]];
    }

    public function test_fetch_imports_rows_from_yahoo(): void
    {
        $stock = $this->makeStock('BBCA', 0);
        Http::fake(['query1.finance.yahoo.com/*' => Http::response($this->payload(5), 200)]);

        $r = app(StockDataService::class)->fetchFromYahoo($stock);

        $this->assertSame(5, $r['imported']);
        $this->assertSame(5, HistoricalPrice::where('stock_id', $stock->id)->where('data_source', 'YAHOO-FINANCE')->count());
    }

    public function test_fetch_replaces_demo_data(): void
    {
        $stock = $this->makeStock('BBCA', 10);
        HistoricalPrice::where('stock_id', $stock->id)->update(['data_source' => config('stocksense.demo_label')]);
        Http::fake(['query1.finance.yahoo.com/*' => Http::response($this->payload(3), 200)]);

        $r = app(StockDataService::class)->fetchFromYahoo($stock);

        $this->assertSame(10, $r['removed_demo']);
        $this->assertSame(3, HistoricalPrice::where('stock_id', $stock->id)->count());
        $this->assertSame(0, HistoricalPrice::where('data_source', config('stocksense.demo_label'))->count());
    }

    public function test_fetch_failure_keeps_existing_data(): void
    {
        $stock = $this->makeStock('BBCA', 10);
        Http::fake(['query1.finance.yahoo.com/*' => Http::response([], 500)]);

        try {
            app(StockDataService::class)->fetchFromYahoo($stock);
            $this->fail('DataSourceException seharusnya dilempar.');
        } catch (DataSourceException $e) {
            $this->assertSame(10, HistoricalPrice::where('stock_id', $stock->id)->count());
        }
    }

    public function test_fetch_command_fails_when_source_is_down(): void
    {
        $this->makeStock('BBCA', 0);
        Http::fake(['query1.finance.yahoo.com/*' => Http::response([], 500)]);

        $this->artisan('stocksense:fetch')->assertFailed();
    }

    public function test_fetch_command_succeeds_with_valid_response(): void
    {
        $this->makeStock('BBCA', 0);
        Http::fake(['query1.finance.yahoo.com/*' => Http::response($this->payload(4), 200)]);

        $this->artisan('stocksense:fetch', ['--symbol' => 'BBCA'])->assertSuccessful();

        $this->assertSame(4, HistoricalPrice::count());
    }
}
