<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stock extends Model
{
    protected $fillable = ['symbol', 'company_name', 'sector', 'description'];

    /** Cache kecil per-instance agar tidak query berulang dalam satu request. */
    protected array $memo = [];

    public function getRouteKeyName(): string
    {
        return 'symbol';
    }

    public function prices(): HasMany
    {
        return $this->hasMany(HistoricalPrice::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }

    public function latestPrice(): ?HistoricalPrice
    {
        if (!array_key_exists('latest', $this->memo)) {
            $this->memo['latest'] = $this->prices()->orderByDesc('trading_date')->first();
        }

        return $this->memo['latest'];
    }

    public function previousPrice(): ?HistoricalPrice
    {
        if (!array_key_exists('previous', $this->memo)) {
            $this->memo['previous'] = $this->prices()->orderByDesc('trading_date')->skip(1)->take(1)->first();
        }

        return $this->memo['previous'];
    }

    /**
     * Perubahan harga terakhir vs hari bursa sebelumnya.
     *
     * @return array{change: float, pct: float}|null
     */
    public function priceChange(): ?array
    {
        $latest = $this->latestPrice();
        $previous = $this->previousPrice();

        if (!$latest || !$previous || $previous->close <= 0) {
            return null;
        }

        $change = $latest->close - $previous->close;

        return [
            'change' => $change,
            'pct' => ($change / $previous->close) * 100,
        ];
    }

    public function latestPrediction(?int $horizon = null): ?Prediction
    {
        $horizon ??= (int) config('stocksense.primary_horizon');
        $key = 'prediction_' . $horizon;

        if (!array_key_exists($key, $this->memo)) {
            $this->memo[$key] = $this->predictions()
                ->where('horizon_days', $horizon)
                ->orderByDesc('prediction_date')
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->first();
        }

        return $this->memo[$key];
    }
}
