<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Prediction extends Model
{
    protected $fillable = [
        'stock_id', 'prediction_date', 'target_date', 'horizon_days', 'base_price',
        'predicted_price', 'predicted_return', 'predicted_direction', 'signal',
        'rsi', 'confidence_score', 'model_version',
    ];

    protected function casts(): array
    {
        return [
            'prediction_date' => 'date:Y-m-d',
            'target_date' => 'date:Y-m-d',
            'horizon_days' => 'integer',
            'base_price' => 'float',
            'predicted_price' => 'float',
            'predicted_return' => 'float',
            'rsi' => 'float',
            'confidence_score' => 'float',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    /**
     * Prediksi terbaru untuk setiap saham pada satu horizon.
     */
    public static function latestForAll(int $horizon): Collection
    {
        $max = static::where('horizon_days', $horizon)->max('prediction_date');

        if (!$max) {
            return collect();
        }

        return static::with('stock')
            ->where('horizon_days', $horizon)
            ->where('prediction_date', '>=', Carbon::parse($max)->subDays(30)->toDateString())
            ->orderByDesc('prediction_date')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->unique('stock_id')
            ->values();
    }

    /** Kalimat ringkas untuk pengguna awam. */
    public function humanSummary(): string
    {
        $pct = abs($this->predicted_return * 100);
        $dir = $this->predicted_return >= 0 ? 'naik' : 'turun';

        return 'Harga diperkirakan ' . $dir . ' sekitar ' . number_format($pct, 1, ',', '.') .
            '% dalam ' . $this->horizon_days . ' hari bursa ke depan, ke kisaran Rp ' .
            number_format($this->predicted_price, 0, ',', '.') . '.';
    }

    /** Alasan singkat di balik saran Beli / Jual / Tahan. */
    public function signalReason(): string
    {
        $cfg = config('stocksense.signal');

        if ($this->signal === 'Beli') {
            return 'Kenaikan yang diperkirakan cukup berarti dan harga belum terlalu mahal secara teknikal.';
        }
        if ($this->signal === 'Jual') {
            return 'Penurunan yang diperkirakan cukup berarti dan harga belum terlalu murah secara teknikal.';
        }

        if ($this->confidence_score === null || $this->confidence_score < $cfg['min_confidence']) {
            return 'Ketepatan prediksi saham ini pada pengujian historis belum cukup meyakinkan, jadi disarankan menunggu.';
        }
        if (abs($this->predicted_return) >= $cfg['threshold'] && $this->rsi !== null) {
            if ($this->predicted_return > 0 && $this->rsi >= $cfg['rsi_overbought']) {
                return 'Harga sudah naik cukup tinggi (jenuh beli), sebaiknya menunggu koreksi.';
            }
            if ($this->predicted_return < 0 && $this->rsi <= $cfg['rsi_oversold']) {
                return 'Harga sudah turun cukup dalam (jenuh jual), belum tepat untuk menjual.';
            }
        }

        return 'Perubahan harga yang diperkirakan kecil, belum ada alasan kuat untuk membeli atau menjual.';
    }
}
