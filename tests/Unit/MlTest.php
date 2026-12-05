<?php

namespace Tests\Unit;

use App\Services\Ml\Features;
use App\Services\Ml\Ridge;
use Tests\TestCase;

class MlTest extends TestCase
{
    public function test_ridge_recovers_linear_relationship(): void
    {
        $X = [];
        $y = [];
        for ($a = 0; $a < 5; $a++) {
            for ($b = 0; $b < 5; $b++) {
                $x1 = (float) $a;
                $x2 = $b * 0.5;
                $X[] = [$x1, $x2];
                $y[] = 2 * $x1 - $x2 + 0.5;
            }
        }

        $model = (new Ridge())->fit($X, $y, 1e-9);

        $this->assertEqualsWithDelta(4.75, $model->predict([2.5, 0.75]), 1e-4);
    }

    public function test_rsi_extremes(): void
    {
        $up = range(100, 140);
        $flat = array_fill(0, 41, 100.0);

        $this->assertEqualsWithDelta(100.0, Features::rsi($up, 40), 1e-9);
        $this->assertEqualsWithDelta(50.0, Features::rsi($flat, 40), 1e-9);
    }

    public function test_features_need_warmup_and_have_expected_size(): void
    {
        $c = [];
        for ($i = 0; $i < 60; $i++) {
            $c[] = 100 + $i * 0.5 + sin($i);
        }

        $this->assertNull(Features::at($c, 10));
        $this->assertCount(7, Features::at($c, 30));
    }
}
