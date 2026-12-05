<?php

use Illuminate\Support\Facades\Schedule;

// Pipeline harian (impor CSV bila ada + prediksi). Aktif jika `php artisan schedule:run`
// dipanggil setiap menit (lihat README: Task Scheduler Windows).
Schedule::command('stocksense:daily')
    ->dailyAt('18:30')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
