<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — StockSense</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/stocksense.css') }}" rel="stylesheet">
</head>
<body>
<div class="ss-auth-wrap">
    <div class="w-100" style="max-width:440px">
        <div class="text-center text-white mb-4">
            <div class="fs-2 fw-bold"><i class="bi bi-graph-up-arrow text-info"></i> StockSense</div>
            <div class="small opacity-75">Prediksi harga &amp; simulasi transaksi saham untuk investor pemula</div>
        </div>
        <div class="card ss-card ss-auth-card shadow-lg mx-auto">
            <div class="card-body p-4 p-md-5">
                @include('partials.alerts')
                @yield('content')
            </div>
        </div>
        <p class="text-center text-white-50 small mt-3 mb-0">
            Aplikasi edukasi &amp; simulasi. Bukan nasihat investasi dan tidak melakukan transaksi sungguhan.
        </p>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
