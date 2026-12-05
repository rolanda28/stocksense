@php
    $items = [
        ['dashboard', 'bi-speedometer2', 'Dashboard', 'dashboard'],
        ['stocks.index', 'bi-bar-chart-line', 'Daftar Saham', 'stocks.*'],
        ['predictions.index', 'bi-lightning-charge', 'Sinyal Saham', 'predictions.*'],
        ['evaluation.index', 'bi-clipboard-data', 'Akurasi Prediksi', 'evaluation.*'],
    ];
    $sim = [
        ['portfolio.index', 'bi-wallet2', 'Portofolio Simulasi', 'portfolio.index'],
        ['portfolio.history', 'bi-clock-history', 'Riwayat Transaksi', 'portfolio.history'],
        ['watchlist.index', 'bi-star', 'Watchlist', 'watchlist.*'],
    ];
@endphp
<aside class="offcanvas-lg offcanvas-start ss-sidebar" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title" id="sidebarLabel">Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body p-0">
        <div class="ss-sidebar-inner">
            <a href="{{ route('dashboard') }}" class="ss-brand"><i class="bi bi-graph-up-arrow"></i> StockSense</a>

            <nav class="nav flex-column ss-nav">
                <div class="ss-nav-label">Analisis</div>
                @foreach ($items as [$route, $icon, $label, $pattern])
                    <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}">
                        <i class="bi {{ $icon }}"></i> {{ $label }}
                    </a>
                @endforeach

                <div class="ss-nav-label">Simulasi</div>
                @foreach ($sim as [$route, $icon, $label, $pattern])
                    <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}">
                        <i class="bi {{ $icon }}"></i> {{ $label }}
                    </a>
                @endforeach

                <div class="ss-nav-label">Akun</div>
                <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}">
                    <i class="bi bi-person-circle"></i> Profil
                </a>
            </nav>

            <div class="ss-sidebar-note">
                <i class="bi bi-shield-exclamation"></i> Mode belajar: uang virtual, bukan transaksi sungguhan. Prediksi tidak menjamin keuntungan.
            </div>
        </div>
    </div>
</aside>
