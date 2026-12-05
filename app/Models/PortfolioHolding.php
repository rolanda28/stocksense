<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioHolding extends Model
{
    protected $fillable = ['portfolio_id', 'stock_id', 'quantity', 'average_buy_price'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'average_buy_price' => 'float',
        ];
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
