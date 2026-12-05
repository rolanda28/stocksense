<?php

namespace App\Services;

/**
 * Aturan sinyal Beli / Jual / Tahan (terdokumentasi, berbasis aturan).
 * Sinyal BUKAN rekomendasi investasi.
 */
final class SignalService
{
    public function decide(float $predictedReturn, ?float $rsi, ?float $confidence): string
    {
        $cfg = config('stocksense.signal');

        // Tanpa bukti backtest, atau backtest di bawah ambang -> jangan beri sinyal aktif.
        if ($confidence === null || $confidence < $cfg['min_confidence']) {
            return 'Tahan';
        }

        if ($predictedReturn >= $cfg['threshold'] && ($rsi === null || $rsi < $cfg['rsi_overbought'])) {
            return 'Beli';
        }

        if ($predictedReturn <= -$cfg['threshold'] && ($rsi === null || $rsi > $cfg['rsi_oversold'])) {
            return 'Jual';
        }

        return 'Tahan';
    }

    /**
     * @return string[]
     */
    public function rules(): array
    {
        $cfg = config('stocksense.signal');
        $thr = number_format($cfg['threshold'] * 100, 1, ',', '.');

        return [
            "Beli: prediksi return ≥ +{$thr}% dan RSI(14) < {$cfg['rsi_overbought']} (belum jenuh beli).",
            "Jual: prediksi return ≤ -{$thr}% dan RSI(14) > {$cfg['rsi_oversold']} (belum jenuh jual).",
            "Tahan: kondisi lain, atau akurasi arah backtest saham tersebut di bawah {$cfg['min_confidence']}% (atau belum ada backtest).",
        ];
    }
}
