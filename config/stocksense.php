<?php

return [

    /*
    | 1 lot = 100 lembar saham (aturan Bursa Efek Indonesia).
    */
    'lot_size' => 100,

    /*
    | Saldo awal virtual (Rupiah) untuk setiap pengguna baru.
    */
    'initial_balance' => (float) env('STOCKSENSE_INITIAL_BALANCE', 100000000),

    /*
    | Horizon prediksi (jumlah hari bursa ke depan) dan horizon utama
    | yang dipakai untuk sinyal di dashboard/daftar saham.
    */
    'horizons' => [3, 5, 7],
    'primary_horizon' => 5,

    /*
    | Jumlah hari bursa terakhir yang dipakai sebagai data uji (walk-forward).
    | 60 hari bursa kurang lebih setara tiga bulan terakhir.
    */
    'test_days' => 60,

    /*
    | Minimal jumlah baris data historis agar prediksi dapat dijalankan.
    */
    'min_history' => 120,

    /*
    | Regularisasi Ridge Regression (engine PHP).
    */
    'ridge_lambda' => 10.0,

    /*
    | Aturan sinyal (terdokumentasi, ditampilkan juga di halaman Prediksi):
    |  - Beli  : return prediksi >= threshold DAN RSI < rsi_overbought
    |  - Jual  : return prediksi <= -threshold DAN RSI > rsi_oversold
    |  - Tahan : selain itu, atau jika akurasi arah backtest < min_confidence
    */
    'signal' => [
        'threshold'      => 0.015,
        'rsi_overbought' => 70,
        'rsi_oversold'   => 30,
        'min_confidence' => 50.0,
    ],

    /*
    | Target directional accuracy proyek (persen).
    */
    'target_directional_accuracy' => 60.0,

    /*
    | Engine Python (opsional). Atur STOCKSENSE_PYTHON di .env bila perlu,
    | misalnya "py" atau "C:\Python312\python.exe" pada Windows.
    */
    'python_bin'     => env('STOCKSENSE_PYTHON', 'python'),
    'python_timeout' => 90,

    /*
    | Sumber data langsung (Yahoo Finance, endpoint tidak resmi tanpa API key).
    | Jika STOCKSENSE_AUTO_FETCH=true, pipeline harian mengambil data terbaru dulu.
    */
    'auto_fetch'  => (bool) env('STOCKSENSE_AUTO_FETCH', false),
    'yahoo_range' => env('STOCKSENSE_YAHOO_RANGE', '2y'),
    'live_label'  => 'YAHOO-FINANCE',

    /*
    | Label sumber data demo dan jumlah hari bursa data demo.
    */
    'demo_label' => 'DEMO-SYNTHETIC',
    'demo_days'  => 520,
];
