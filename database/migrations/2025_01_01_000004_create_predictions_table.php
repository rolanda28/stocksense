<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->date('prediction_date');
            $table->date('target_date');
            $table->unsignedTinyInteger('horizon_days');
            $table->decimal('base_price', 15, 2);
            $table->decimal('predicted_price', 15, 2);
            $table->decimal('predicted_return', 10, 6);
            $table->string('predicted_direction', 10);
            $table->string('signal', 10);
            $table->decimal('rsi', 6, 2)->nullable();
            $table->decimal('confidence_score', 5, 2)->nullable();
            $table->string('model_version', 50);
            $table->timestamps();

            $table->unique(['stock_id', 'prediction_date', 'horizon_days', 'model_version'], 'pred_unique');
            $table->index(['stock_id', 'horizon_days', 'prediction_date'], 'pred_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions');
    }
};
