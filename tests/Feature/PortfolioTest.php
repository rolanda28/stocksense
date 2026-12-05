<?php

namespace Tests\Feature;

use App\Models\SimulatedTransaction;
use App\Services\PortfolioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MakesMarketData;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use MakesMarketData;
    use RefreshDatabase;

    public function test_user_can_buy_simulated_stock(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('BBCA');
        $price = $stock->latestPrice()->close;
        $initial = (float) config('stocksense.initial_balance');

        $this->actingAs($user)
            ->post(route('portfolio.buy'), ['stock_id' => $stock->id, 'lots' => 10])
            ->assertRedirect(route('portfolio.index'))
            ->assertSessionHas('success');

        $portfolio = $this->portfolioOf($user);
        $holding = $portfolio->holdings()->first();

        $this->assertEqualsWithDelta($initial - 1000 * $price, $portfolio->cash_balance, 0.01);
        $this->assertSame(1000, $holding->quantity); // 10 lot = 1.000 lembar
        $this->assertEqualsWithDelta($price, $holding->average_buy_price, 0.01);
        $this->assertSame(1, $portfolio->transactions()->count());
    }

    public function test_buy_is_rejected_when_balance_is_insufficient(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('BBCA');
        $initial = (float) config('stocksense.initial_balance');

        $this->actingAs($user)
            ->post(route('portfolio.buy'), ['stock_id' => $stock->id, 'lots' => 1000000])
            ->assertSessionHasErrors('lots');

        $portfolio = $this->portfolioOf($user);
        $this->assertEquals($initial, $portfolio->cash_balance);
        $this->assertSame(0, $portfolio->holdings()->count());
        $this->assertSame(0, $portfolio->transactions()->count());
    }

    public function test_buy_requires_positive_quantity(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('BBCA');

        $this->actingAs($user)
            ->post(route('portfolio.buy'), ['stock_id' => $stock->id, 'lots' => 0])
            ->assertSessionHasErrors('lots');
    }

    public function test_user_can_sell_simulated_stock(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('BBCA');
        $price = $stock->latestPrice()->close;
        $initial = (float) config('stocksense.initial_balance');
        app(PortfolioService::class)->buy($this->portfolioOf($user), $stock, 1000);

        $this->actingAs($user)
            ->post(route('portfolio.sell'), ['stock_id' => $stock->id, 'lots' => 4])
            ->assertRedirect(route('portfolio.index'))
            ->assertSessionHas('success');

        $portfolio = $this->portfolioOf($user);

        $this->assertSame(600, $portfolio->holdings()->first()->quantity);
        $this->assertEqualsWithDelta($initial - 600 * $price, $portfolio->cash_balance, 0.01);

        $sell = $portfolio->transactions()->where('transaction_type', 'SELL')->first();
        $this->assertNotNull($sell);
        $this->assertEqualsWithDelta(0.0, $sell->realized_pl, 0.01);
    }

    public function test_sell_is_rejected_when_holding_is_insufficient(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('BBCA');
        app(PortfolioService::class)->buy($this->portfolioOf($user), $stock, 500);

        $this->actingAs($user)
            ->post(route('portfolio.sell'), ['stock_id' => $stock->id, 'lots' => 100])
            ->assertSessionHasErrors('lots');

        $this->assertSame(500, $this->portfolioOf($user)->holdings()->first()->quantity);
    }

    public function test_selling_everything_removes_the_holding(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('BBCA');
        app(PortfolioService::class)->buy($this->portfolioOf($user), $stock, 500);

        $this->actingAs($user)
            ->post(route('portfolio.sell'), ['stock_id' => $stock->id, 'lots' => 5]);

        $this->assertSame(0, $this->portfolioOf($user)->holdings()->count());
    }

    public function test_transaction_history_lists_transactions(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('ZZQX');
        app(PortfolioService::class)->buy($this->portfolioOf($user), $stock, 300);

        $this->actingAs($user)
            ->get(route('portfolio.history'))
            ->assertOk()
            ->assertSee('ZZQX')
            ->assertSee('BELI')
            ->assertSee('3 lot');
    }

    public function test_portfolio_data_is_isolated_between_users(): void
    {
        $alice = $this->makeUser();
        $bob = $this->makeUser();
        $stock = $this->makeStock('ZZQX');
        app(PortfolioService::class)->buy($this->portfolioOf($alice), $stock, 300);

        $this->actingAs($bob)
            ->get(route('portfolio.history'))
            ->assertOk()
            ->assertDontSee('ZZQX');

        $this->assertSame(0, SimulatedTransaction::where('portfolio_id', $this->portfolioOf($bob)->id)->count());

        // Bob tidak bisa menjual saham milik Alice.
        $this->actingAs($bob)
            ->post(route('portfolio.sell'), ['stock_id' => $stock->id, 'lots' => 1])
            ->assertSessionHasErrors('lots');
        $this->assertSame(300, $this->portfolioOf($alice)->holdings()->first()->quantity);
    }

    public function test_portfolio_page_renders_with_data(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('BBCA');
        app(PortfolioService::class)->buy($this->portfolioOf($user), $stock, 300);

        $this->actingAs($user)
            ->get(route('portfolio.index'))
            ->assertOk()
            ->assertSee('Kepemilikan saham')
            ->assertSee('BBCA');
    }
}
