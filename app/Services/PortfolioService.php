<?php

namespace App\Services;

use App\Exceptions\TradeException;
use App\Models\HistoricalPrice;
use App\Models\Portfolio;
use App\Models\PortfolioHolding;
use App\Models\SimulatedTransaction;
use App\Models\Stock;
use App\Models\User;
use App\Support\Fmt;
use Illuminate\Support\Facades\DB;

class PortfolioService
{
    public function createFor(User $user): Portfolio
    {
        $initial = (float) config('stocksense.initial_balance');

        return Portfolio::firstOrCreate(
            ['user_id' => $user->id],
            ['initial_balance' => $initial, 'cash_balance' => $initial]
        );
    }

    /**
     * Harga referensi transaksi = harga penutupan terakhir yang tercatat di database.
     */
    public function referencePrice(Stock $stock): HistoricalPrice
    {
        $price = $stock->latestPrice();

        if (!$price || $price->close <= 0) {
            throw new TradeException("Belum ada harga referensi yang tercatat untuk {$stock->symbol}.");
        }

        return $price;
    }

    public function buy(Portfolio $portfolio, Stock $stock, int $quantity): SimulatedTransaction
    {
        if ($quantity <= 0) {
            throw new TradeException('Jumlah saham harus lebih besar dari nol.');
        }

        return DB::transaction(function () use ($portfolio, $stock, $quantity) {
            $locked = Portfolio::whereKey($portfolio->id)->lockForUpdate()->firstOrFail();

            $reference = $this->referencePrice($stock);
            $price = (float) $reference->close;
            $total = round($price * $quantity, 2);

            if ($locked->cash_balance < $total) {
                throw new TradeException(
                    'Saldo tidak cukup. Dibutuhkan ' . Fmt::rp($total) .
                    ', saldo Anda ' . Fmt::rp($locked->cash_balance) . '.'
                );
            }

            $holding = PortfolioHolding::where('portfolio_id', $locked->id)
                ->where('stock_id', $stock->id)
                ->lockForUpdate()
                ->first();

            if ($holding) {
                $newQty = $holding->quantity + $quantity;
                $avg = (($holding->quantity * $holding->average_buy_price) + $total) / $newQty;
                $holding->update(['quantity' => $newQty, 'average_buy_price' => round($avg, 2)]);
            } else {
                PortfolioHolding::create([
                    'portfolio_id' => $locked->id,
                    'stock_id' => $stock->id,
                    'quantity' => $quantity,
                    'average_buy_price' => $price,
                ]);
            }

            $locked->update(['cash_balance' => round($locked->cash_balance - $total, 2)]);

            return SimulatedTransaction::create([
                'portfolio_id' => $locked->id,
                'stock_id' => $stock->id,
                'transaction_type' => 'BUY',
                'quantity' => $quantity,
                'price' => $price,
                'total_amount' => $total,
                'realized_pl' => null,
                'transaction_date' => now(),
            ]);
        });
    }

    public function sell(Portfolio $portfolio, Stock $stock, int $quantity): SimulatedTransaction
    {
        if ($quantity <= 0) {
            throw new TradeException('Jumlah saham harus lebih besar dari nol.');
        }

        return DB::transaction(function () use ($portfolio, $stock, $quantity) {
            $locked = Portfolio::whereKey($portfolio->id)->lockForUpdate()->firstOrFail();

            $holding = PortfolioHolding::where('portfolio_id', $locked->id)
                ->where('stock_id', $stock->id)
                ->lockForUpdate()
                ->first();

            if (!$holding || $holding->quantity < $quantity) {
                $owned = $holding ? $holding->quantity : 0;
                throw new TradeException(
                    "Lot yang dijual melebihi kepemilikan {$stock->symbol} (Anda punya " . Fmt::lot($owned) . ' lot).'
                );
            }

            $reference = $this->referencePrice($stock);
            $price = (float) $reference->close;
            $total = round($price * $quantity, 2);
            $realized = round(($price - $holding->average_buy_price) * $quantity, 2);

            $remaining = $holding->quantity - $quantity;
            if ($remaining === 0) {
                $holding->delete();
            } else {
                $holding->update(['quantity' => $remaining]);
            }

            $locked->update(['cash_balance' => round($locked->cash_balance + $total, 2)]);

            return SimulatedTransaction::create([
                'portfolio_id' => $locked->id,
                'stock_id' => $stock->id,
                'transaction_type' => 'SELL',
                'quantity' => $quantity,
                'price' => $price,
                'total_amount' => $total,
                'realized_pl' => $realized,
                'transaction_date' => now(),
            ]);
        });
    }

    /**
     * Ringkasan nilai portofolio.
     */
    public function summary(Portfolio $portfolio): array
    {
        $holdings = $portfolio->holdings()->with('stock')->get()
            ->sortBy(fn ($h) => $h->stock->symbol)
            ->values();

        $rows = [];
        $marketValue = 0.0;
        $unrealized = 0.0;

        foreach ($holdings as $holding) {
            $ref = $holding->stock->latestPrice();
            $price = $ref ? $ref->close : $holding->average_buy_price;
            $value = $price * $holding->quantity;
            $pl = ($price - $holding->average_buy_price) * $holding->quantity;

            $marketValue += $value;
            $unrealized += $pl;

            $rows[] = [
                'holding' => $holding,
                'price' => $price,
                'price_date' => $ref?->trading_date,
                'market_value' => $value,
                'unrealized' => $pl,
                'unrealized_pct' => $holding->average_buy_price > 0
                    ? ($price / $holding->average_buy_price - 1) * 100
                    : 0.0,
            ];
        }

        $realized = (float) $portfolio->transactions()
            ->where('transaction_type', 'SELL')
            ->sum('realized_pl');

        $total = $portfolio->cash_balance + $marketValue;
        $totalPl = $total - $portfolio->initial_balance;

        return [
            'cash' => $portfolio->cash_balance,
            'initial' => $portfolio->initial_balance,
            'market_value' => $marketValue,
            'total_value' => $total,
            'unrealized_pl' => $unrealized,
            'realized_pl' => $realized,
            'total_pl' => $totalPl,
            'total_pl_pct' => $portfolio->initial_balance > 0 ? ($totalPl / $portfolio->initial_balance) * 100 : 0.0,
            'rows' => $rows,
        ];
    }
}
