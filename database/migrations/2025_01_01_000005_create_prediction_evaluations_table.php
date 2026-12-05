<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prediction_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->date('evaluation_date');
            $table->unsignedTinyInteger('horizon_days');
            $table->decimal('base_price', 15, 2);
            $table->decimal('actual_price', 15, 2);
            $table->decimal('predicted_price', 15, 2);
            $table->decimal('absolute_error', 15, 2);
            $table->boolean('direction_correct');
            $table->decimal('baseline_error', 15, 2)->nullable();
            $table->boolean('baseline_direction_correct')->nullable();
            $table->string('model_version', 50);
            $table->timestamps();

            $table->unique(['stock_id', 'evaluation_date', 'horizon_days', 'model_version'], 'eval_unique');
            $table->index(['model_version', 'horizon_days'], 'eval_model_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prediction_evaluations');
    }
};
