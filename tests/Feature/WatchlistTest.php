<?php

namespace Tests\Feature;

use App\Models\Watchlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MakesMarketData;
use Tests\TestCase;

class WatchlistTest extends TestCase
{
    use MakesMarketData;
    use RefreshDatabase;

    public function test_user_can_add_stock_to_watchlist(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('BBCA');

        $this->actingAs($user)
            ->post(route('watchlist.store'), ['stock_id' => $stock->id])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('watchlists', ['user_id' => $user->id, 'stock_id' => $stock->id]);
    }

    public function test_stock_cannot_be_added_twice(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('BBCA');

        $this->actingAs($user)->post(route('watchlist.store'), ['stock_id' => $stock->id]);
        $this->actingAs($user)->post(route('watchlist.store'), ['stock_id' => $stock->id])
            ->assertSessionHas('warning');

        $this->assertSame(1, Watchlist::where('user_id', $user->id)->count());
    }

    public function test_user_can_remove_stock_from_watchlist(): void
    {
        $user = $this->makeUser();
        $stock = $this->makeStock('BBCA');
        Watchlist::create(['user_id' => $user->id, 'stock_id' => $stock->id]);

        $this->actingAs($user)
            ->delete(route('watchlist.destroy', $stock))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('watchlists', ['user_id' => $user->id, 'stock_id' => $stock->id]);
    }

    public function test_watchlists_are_isolated_between_users(): void
    {
        $alice = $this->makeUser();
        $bob = $this->makeUser();
        $stock = $this->makeStock('ZZQX');
        Watchlist::create(['user_id' => $alice->id, 'stock_id' => $stock->id]);

        $this->actingAs($bob)->get(route('watchlist.index'))
            ->assertOk()
            ->assertDontSee('ZZQX');

        $this->actingAs($alice)->get(route('watchlist.index'))
            ->assertOk()
            ->assertSee('ZZQX');
    }
}
