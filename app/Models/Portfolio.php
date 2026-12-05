<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Portfolio extends Model
{
    protected $fillable = ['user_id', 'initial_balance', 'cash_balance'];

    protected function casts(): array
    {
        return [
            'initial_balance' => 'float',
            'cash_balance' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function holdings(): HasMany
    {
        return $this->hasMany(PortfolioHolding::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(SimulatedTransaction::class);
    }
}
