<?php

namespace Tests\Support;

use App\Models\HistoricalPrice;
use App\Models\Portfolio;
use App\Models\Stock;
use App\Models\User;
use App\Services\PortfolioService;
use Carbon\Carbon;

trait MakesMarketData
{
    protected function makeStock(string $symbol = 'BBCA', int $days = 160, float $start = 1000): Stock
    {
        $stock = Stock::create([
            'symbol' => $symbol,
            'company_name' => $symbol . ' Tbk',
            'sector' => 'Keuangan',
        ]);

        if ($days > 0) {
            $this->fillPrices($stock, $days, $start);
        }

        return $stock;
    }

    protected function fillPrices(Stock $stock, int $days, float $start = 1000): void
    {
        $date = Carbon::parse('2026-01-05'); // Senin
        $rows = [];
        $i = 0;

        while (count($rows) < $days) {
            if (!$date->isWeekend()) {
                $close = round($start * (1 + 0.0008 * $i + 0.03 * sin($i / 4.0)), 2);
                $rows[] = [
                    'stock_id' => $stock->id,
                    'trading_date' => $date->toDateString(),
                    'open' => $close,
                    'high' => round($close * 1.01, 2),
                    'low' => round($close * 0.99, 2),
                    'close' => $close,
                    'volume' => 1000000,
                    'data_source' => 'TEST',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $i++;
            }
            $date->addDay();
        }

        HistoricalPrice::insert($rows);
    }

    protected function makeUser(): User
    {
        $user = User::factory()->create();
        app(PortfolioService::class)->createFor($user);

        return $user;
    }

    protected function portfolioOf(User $user): Portfolio
    {
        return Portfolio::where('user_id', $user->id)->firstOrFail();
    }
}
