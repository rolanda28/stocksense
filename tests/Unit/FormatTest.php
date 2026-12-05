<?php

namespace Tests\Unit;

use App\Models\Prediction;
use App\Support\Fmt;
use Tests\TestCase;

class FormatTest extends TestCase
{
    public function test_shares_are_shown_as_lots(): void
    {
        $this->assertSame('10', Fmt::lot(1000));
        $this->assertSame('1,50', Fmt::lot(150));
    }

    public function test_prediction_has_plain_language_summary_and_reason(): void
    {
        $p = new Prediction([
            'predicted_return' => 0.02,
            'predicted_price' => 10200,
            'horizon_days' => 5,
            'signal' => 'Beli',
        ]);

        $this->assertStringContainsString('naik', $p->humanSummary());
        $this->assertStringContainsString('5 hari', $p->humanSummary());
        $this->assertNotSame('', $p->signalReason());

        $hold = new Prediction(['predicted_return' => 0.001, 'signal' => 'Tahan', 'confidence_score' => 70, 'rsi' => 50]);
        $this->assertStringContainsString('kecil', $hold->signalReason());

        $weak = new Prediction(['predicted_return' => 0.05, 'signal' => 'Tahan', 'confidence_score' => 40, 'rsi' => 50]);
        $this->assertStringContainsString('belum cukup meyakinkan', $weak->signalReason());
    }
}
