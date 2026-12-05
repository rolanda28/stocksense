<?php

namespace Tests\Feature;

use App\Exceptions\DataSourceException;
use App\Exceptions\EngineUnavailableException;
use App\Exceptions\InsufficientDataException;
use App\Models\HistoricalPrice;
use App\Models\Prediction;
use App\Models\PredictionEvaluation;
use App\Services\Ml\PhpEngine;
use App\Services\Ml\PythonEngine;
use App\Services\PredictionService;
use App\Services\StockDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MakesMarketData;
use Tests\TestCase;

class PredictionTest extends TestCase
{
    use MakesMarketData;
    use RefreshDatabase;

    public function test_prediction_run_stores_predictions_and_evaluations(): void
    {
        $stock = $this->makeStock('BBCA', 200);

        $result = app(PredictionService::class)->runForStock($stock, new PhpEngine());

        $this->assertSame(3, Prediction::count());
        $this->assertGreaterThan(0, PredictionEvaluation::count());
        $this->assertContains(Prediction::first()->signal, ['Beli', 'Jual', 'Tahan']);
        $this->assertSame('php-ridge-v1', Prediction::first()->model_version);
        $this->assertLessThan(3000, $result['elapsed_ms'], 'Waktu prediksi melebihi target 3 detik.');
    }

    public function test_prediction_is_idempotent_for_same_day(): void
    {
        $stock = $this->makeStock('BBCA', 200);
        $service = app(PredictionService::class);

        $service->runForStock($stock, new PhpEngine());
        $evalCount = PredictionEvaluation::count();
        $service->runForStock($stock, new PhpEngine());

        $this->assertSame(3, Prediction::count());
        $this->assertSame($evalCount, PredictionEvaluation::count());
    }

    public function test_prediction_requires_enough_history(): void
    {
        $stock = $this->makeStock('SHRT', 50);

        $this->expectException(InsufficientDataException::class);

        app(PredictionService::class)->runForStock($stock, new PhpEngine());
    }

    public function test_backtest_does_not_use_future_data(): void
    {
        $stock = $this->makeStock('BBCA', 200);
        $service = app(PredictionService::class);
        $series = $service->loadSeries($stock);

        $a = (new PhpEngine())->run($series, [5], 60);

        // Ubah 5 hari terakhir secara drastis: evaluasi pertama TIDAK boleh berubah.
        $changed = $series;
        for ($k = count($changed) - 5; $k < count($changed); $k++) {
            $changed[$k]['close'] *= 1.5;
        }
        $b = (new PhpEngine())->run($changed, [5], 60);

        $this->assertEqualsWithDelta(
            $a['horizons'][5]['evaluations'][0]['predicted_price'],
            $b['horizons'][5]['evaluations'][0]['predicted_price'],
            1e-9
        );
    }

    public function test_prediction_page_lists_signals(): void
    {
        $stock = $this->makeStock('BBCA', 200);
        app(PredictionService::class)->runForStock($stock, new PhpEngine());

        $this->actingAs($this->makeUser())
            ->get(route('predictions.index'))
            ->assertOk()
            ->assertSee('BBCA')
            ->assertSee('Bagaimana saran ditentukan');
    }

    public function test_evaluation_page_shows_metrics(): void
    {
        $stock = $this->makeStock('BBCA', 200);
        app(PredictionService::class)->runForStock($stock, new PhpEngine());

        $this->actingAs($this->makeUser())
            ->get(route('evaluation.index'))
            ->assertOk()
            ->assertSee('Directional accuracy')
            ->assertSee('MAE')
            ->assertSee('RMSE');
    }

    public function test_evaluation_page_handles_no_data(): void
    {
        $this->actingAs($this->makeUser())
            ->get(route('evaluation.index'))
            ->assertOk()
            ->assertSee('Belum ada hasil evaluasi');
    }

    public function test_python_engine_failure_is_reported_cleanly(): void
    {
        $stock = $this->makeStock('BBCA', 200);
        $series = app(PredictionService::class)->loadSeries($stock);
        config(['stocksense.python_bin' => 'binary-python-yang-tidak-ada-xyz']);

        $this->expectException(EngineUnavailableException::class);

        (new PythonEngine())->run($series, [5], 60);
    }

    public function test_import_command_fails_when_data_source_is_missing(): void
    {
        $this->artisan('stocksense:import-csv', ['path' => storage_path('tidak-ada/file.csv')])
            ->assertFailed();
    }

    public function test_csv_import_skips_invalid_rows(): void
    {
        $stock = $this->makeStock('BBCA', 0);

        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'BBCA.JK.csv';
        file_put_contents($path, implode("\n", [
            'Date,Open,High,Low,Close,Adj Close,Volume',
            '2026-01-05,100,105,99,104,104,1000',
            '2026-01-06,104,108,103,107,107,2000',
            '2026-01-07,abc,108,103,107,107,2000',
            '2026-01-08,107,110,106,109,109,3000',
        ]));

        $result = app(StockDataService::class)->importCsv($path, null, 'TEST-CSV');
        @unlink($path);

        $this->assertSame('BBCA', $result['symbol']);
        $this->assertSame(3, $result['imported']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(3, HistoricalPrice::where('stock_id', $stock->id)->count());
    }

    public function test_csv_import_rejects_unknown_stock(): void
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'XXXX.csv';
        file_put_contents($path, "Date,Open,High,Low,Close\n2026-01-05,1,2,1,2\n");

        try {
            $this->expectException(DataSourceException::class);
            app(StockDataService::class)->importCsv($path);
        } finally {
            @unlink($path);
        }
    }
}
