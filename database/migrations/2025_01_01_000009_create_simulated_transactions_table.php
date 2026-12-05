<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simulated_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_id')->constrained()->cascadeOnDelete();
            $table->string('transaction_type', 4); // BUY | SELL
            $table->unsignedBigInteger('quantity');
            $table->decimal('price', 15, 2);
            $table->decimal('total_amount', 18, 2);
            $table->decimal('realized_pl', 18, 2)->nullable(); // hanya untuk SELL
            $table->dateTime('transaction_date');
            $table->timestamps();

            $table->index(['portfolio_id', 'transaction_date'], 'tx_portfolio_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulated_transactions');
    }
};
