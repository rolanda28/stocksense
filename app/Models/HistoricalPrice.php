<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoricalPrice extends Model
{
    protected $fillable = [
        'stock_id', 'trading_date', 'open', 'high', 'low', 'close', 'volume', 'data_source',
    ];

    protected function casts(): array
    {
        return [
            'trading_date' => 'date:Y-m-d',
            'open' => 'float',
            'high' => 'float',
            'low' => 'float',
            'close' => 'float',
            'volume' => 'integer',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    public function isDemo(): bool
    {
        return $this->data_source === config('stocksense.demo_label');
    }
}
