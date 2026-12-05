<?php

namespace Tests\Unit;

use App\Services\SignalService;
use Tests\TestCase;

class SignalServiceTest extends TestCase
{
    public function test_buy_signal(): void
    {
        $this->assertSame('Beli', (new SignalService())->decide(0.03, 50.0, 60.0));
    }

    public function test_sell_signal(): void
    {
        $this->assertSame('Jual', (new SignalService())->decide(-0.03, 50.0, 60.0));
    }

    public function test_small_move_is_hold(): void
    {
        $this->assertSame('Tahan', (new SignalService())->decide(0.005, 50.0, 60.0));
    }

    public function test_overbought_blocks_buy(): void
    {
        $this->assertSame('Tahan', (new SignalService())->decide(0.03, 80.0, 60.0));
    }

    public function test_oversold_blocks_sell(): void
    {
        $this->assertSame('Tahan', (new SignalService())->decide(-0.03, 20.0, 60.0));
    }

    public function test_low_or_missing_backtest_accuracy_forces_hold(): void
    {
        $service = new SignalService();

        $this->assertSame('Tahan', $service->decide(0.05, 50.0, 40.0));
        $this->assertSame('Tahan', $service->decide(0.05, 50.0, null));
    }
}
