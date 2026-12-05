<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimulatedTransaction extends Model
{
    protected $fillable = [
        'portfolio_id', 'stock_id', 'transaction_type', 'quantity', 'price',
        'total_amount', 'realized_pl', 'transaction_date',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'price' => 'float',
            'total_amount' => 'float',
            'realized_pl' => 'float',
            'transaction_date' => 'datetime',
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

    public function isBuy(): bool
    {
        return $this->transaction_type === 'BUY';
    }
}
