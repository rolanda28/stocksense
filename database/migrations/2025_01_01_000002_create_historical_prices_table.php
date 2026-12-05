<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->date('trading_date');
            $table->decimal('open', 15, 2);
            $table->decimal('high', 15, 2);
            $table->decimal('low', 15, 2);
            $table->decimal('close', 15, 2);
            $table->unsignedBigInteger('volume')->default(0);
            $table->string('data_source', 50);
            $table->timestamps();

            $table->unique(['stock_id', 'trading_date'], 'hp_stock_date_unique');
            $table->index('trading_date', 'hp_trading_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_prices');
    }
};
