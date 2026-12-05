<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PredictionEvaluation extends Model
{
    protected $fillable = [
        'stock_id', 'evaluation_date', 'horizon_days', 'base_price', 'actual_price',
        'predicted_price', 'absolute_error', 'direction_correct', 'baseline_error',
        'baseline_direction_correct', 'model_version',
    ];

    protected function casts(): array
    {
        return [
            'evaluation_date' => 'date:Y-m-d',
            'horizon_days' => 'integer',
            'base_price' => 'float',
            'actual_price' => 'float',
            'predicted_price' => 'float',
            'absolute_error' => 'float',
            'direction_correct' => 'boolean',
            'baseline_error' => 'float',
            'baseline_direction_correct' => 'boolean',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
