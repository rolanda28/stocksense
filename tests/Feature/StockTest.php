<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MakesMarketData;
use Tests\TestCase;

class StockTest extends TestCase
{
    use MakesMarketData;
    use RefreshDatabase;

    public function test_stock_list_is_displayed(): void
    {
        $this->makeStock('BBCA');
        $this->makeStock('TLKM');

        $this->actingAs($this->makeUser())
            ->get(route('stocks.index'))
            ->assertOk()
            ->assertSee('BBCA')
            ->assertSee('TLKM');
    }

    public function test_stock_search_filters_results(): void
    {
        $this->makeStock('BBCA');
        $this->makeStock('TLKM');

        $this->actingAs($this->makeUser())
            ->get(route('stocks.index', ['q' => 'TLKM']))
            ->assertOk()
            ->assertSee('TLKM')
            ->assertDontSee('BBCA Tbk');
    }

    public function test_stock_detail_shows_price_and_data_source(): void
    {
        $stock = $this->makeStock('BBCA');

        $this->actingAs($this->makeUser())
            ->get(route('stocks.show', $stock))
            ->assertOk()
            ->assertSee('BBCA')
            ->assertSee('Sumber data: TEST');
    }

    public function test_historical_price_endpoint_returns_data(): void
    {
        $stock = $this->makeStock('BBCA', 160);

        $this->actingAs($this->makeUser())
            ->getJson(route('stocks.prices', $stock))
            ->assertOk()
            ->assertJsonCount(120, 'labels')
            ->assertJsonCount(120, 'close');
    }

    public function test_stock_without_price_data_is_handled(): void
    {
        $stock = $this->makeStock('KOSG', 0);

        $this->actingAs($this->makeUser())
            ->get(route('stocks.show', $stock))
            ->assertOk()
            ->assertSee('Belum ada data harga');
    }

    public function test_dashboard_handles_empty_database(): void
    {
        $this->actingAs($this->makeUser())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada data saham');
    }

    public function test_dashboard_shows_portfolio_values(): void
    {
        $this->makeStock('BBCA');

        $this->actingAs($this->makeUser())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Saldo virtual')
            ->assertSee('Watchlist');
    }
}
