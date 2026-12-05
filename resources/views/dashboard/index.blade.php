@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@include('partials.demo-banner')

@if ($stockCount === 0)
    <div class="card ss-card text-center p-5">
        <i class="bi bi-database-exclamation display-4 text-muted"></i>
        <h5 class="mt-3">Belum ada data saham</h5>
        <p class="text-muted mb-3">Jalankan <code>php artisan migrate --seed</code> untuk mengisi data awal,
            atau ambil data asli dengan <code>php artisan stocksense:fetch</code>.</p>
        <div><a href="{{ route('stocks.index') }}" class="btn btn-ss">Buka Daftar Saham</a></div>
    </div>
@else
    @php($firstName = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first())
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Halo, {{ $firstName }}</h4>
        <div class="text-muted">Pantau saham, lihat sinyal, dan latihan bertransaksi dengan uang virtual.</div>
    </div>

    @if ($txCount === 0)
        <div class="card ss-card mb-4 border-start border-4 border-primary">
            <div class="card-body">
                <div class="fw-semibold mb-2"><i class="bi bi-rocket-takeoff me-1"></i> Mulai dalam 3 langkah</div>
                <div class="row g-3 small">
                    <div class="col-md-4"><span class="badge text-bg-primary me-2">1</span>Pilih saham di <a href="{{ route('stocks.index') }}">Daftar Saham</a> dan tambahkan ke Watchlist.</div>
                    <div class="col-md-4"><span class="badge text-bg-primary me-2">2</span>Lihat saran Beli/Jual/Tahan di <a href="{{ route('predictions.index') }}">Sinyal Saham</a>.</div>
                    <div class="col-md-4"><span class="badge text-bg-primary me-2">3</span>Coba beli di <a href="{{ route('portfolio.index') }}">Portofolio Simulasi</a> dengan saldo virtual {{ \App\Support\Fmt::rp($summary['initial']) }}.</div>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card ss-card h-100"><div class="card-body d-flex align-items-center gap-3">
                <span class="ss-stat-icon bg-info-subtle text-info-emphasis"><i class="bi bi-pie-chart"></i></span>
                <div>
                    <div class="ss-stat-label">Nilai portofolio</div>
                    <div class="ss-stat-value">{{ \App\Support\Fmt::rp($summary['total_value']) }}</div>
                    <div class="small {{ $summary['total_pl'] >= 0 ? 'text-up' : 'text-down' }}">
                        {{ $summary['total_pl'] >= 0 ? 'Untung' : 'Rugi' }} {{ \App\Support\Fmt::rp(abs($summary['total_pl'])) }} ({{ \App\Support\Fmt::pct($summary['total_pl_pct']) }})
                    </div>
                </div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card ss-card h-100"><div class="card-body d-flex align-items-center gap-3">
                <span class="ss-stat-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <div class="ss-stat-label">Saldo virtual</div>
                    <div class="ss-stat-value">{{ \App\Support\Fmt::rp($summary['cash']) }}</div>
                    <div class="small text-muted">siap dipakai belanja</div>
                </div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card ss-card h-100"><div class="card-body d-flex align-items-center gap-3">
                <span class="ss-stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-lightning-charge"></i></span>
                <div>
                    <div class="ss-stat-label">Saran hari ini</div>
                    <div class="ss-stat-value">{{ $signalCounts['Beli'] ?? 0 }} <small class="fs-6 text-muted">Beli</small></div>
                    <div class="small text-muted">{{ $signalCounts['Jual'] ?? 0 }} Jual · {{ $signalCounts['Tahan'] ?? 0 }} Tahan</div>
                </div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card ss-card h-100"><div class="card-body d-flex align-items-center gap-3">
                <span class="ss-stat-icon bg-primary-subtle text-primary"><i class="bi bi-star"></i></span>
                <div>
                    <div class="ss-stat-label">Watchlist</div>
                    <div class="ss-stat-value">{{ $watched->count() }} <small class="fs-6 text-muted">saham</small></div>
                    <div class="small text-muted">dari {{ $stockCount }} saham tersedia</div>
                </div>
            </div></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card ss-card h-100">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-graph-up me-1"></i> Pergerakan harga (3 bulan)</span>
                    @if ($chartStock)
                        <select id="chartSelect" class="form-select form-select-sm w-auto" data-url="{{ url('/stocks') }}" aria-label="Pilih saham">
                            @foreach ($chartOptions as $opt)
                                <option value="{{ $opt->symbol }}" @selected($opt->id === $chartStock->id)>{{ $opt->symbol }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="card-body"><div class="ss-chart"><canvas id="priceChart"></canvas></div></div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card ss-card h-100">
                <div class="card-header d-flex justify-content-between"><span><i class="bi bi-star me-1"></i> Watchlist Anda</span>
                    <a href="{{ route('watchlist.index') }}" class="small">Semua</a></div>
                <div class="card-body p-0">
                    @if ($watched->isEmpty())
                        <div class="p-4 text-center text-muted">
                            Belum ada saham favorit.
                            <div class="mt-3"><a href="{{ route('stocks.index') }}" class="btn btn-sm btn-ss">Cari saham</a></div>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover ss-table mb-0">
                                <tbody>
                                @foreach ($watched->take(8) as $s)
                                    @php($ch = $s->priceChange())
                                    <tr>
                                        <td><a class="ss-symbol" href="{{ route('stocks.show', $s) }}">{{ $s->symbol }}</a>
                                            <div class="small text-muted">{{ \App\Support\Fmt::num($s->latestPrice()?->close) }}</div></td>
                                        <td class="text-end"><x-price-change :change="$ch['change'] ?? null" :pct="$ch['pct'] ?? null" /></td>
                                        <td class="text-end"><x-signal-badge :signal="$s->latestPrediction()?->signal" /></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card ss-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-lightning-charge me-1"></i> Saran terbaru ({{ $horizon }} hari ke depan)</span>
            <a href="{{ route('predictions.index') }}" class="btn btn-sm btn-outline-secondary">Lihat semua</a>
        </div>
        <div class="card-body p-0">
            @if ($latestSignals->isEmpty())
                <div class="p-4 text-center text-muted">
                    Belum ada prediksi. Jalankan <code>php artisan stocksense:predict</code>.
                </div>
            @else
                @php($order = ['Beli' => 0, 'Jual' => 1, 'Tahan' => 2])
                <div class="table-responsive">
                    <table class="table table-hover ss-table mb-0">
                        <thead><tr><th>Saham</th><th class="text-end">Harga</th><th class="text-end">Perkiraan</th><th>Saran</th><th class="text-end d-none d-md-table-cell">Ketepatan historis</th></tr></thead>
                        <tbody>
                        @foreach ($latestSignals->sortBy(fn ($p) => [$order[$p->signal] ?? 3, $p->stock->symbol])->take(8) as $p)
                            <tr>
                                <td><a class="ss-symbol" href="{{ route('stocks.show', $p->stock) }}">{{ $p->stock->symbol }}</a>
                                    <div class="small text-muted d-none d-sm-block">{{ $p->stock->company_name }}</div></td>
                                <td class="text-end">{{ \App\Support\Fmt::num($p->base_price) }}</td>
                                <td class="text-end {{ $p->predicted_return >= 0 ? 'text-up' : 'text-down' }}">{{ \App\Support\Fmt::pct($p->predicted_return * 100, 1) }}</td>
                                <td><x-signal-badge :signal="$p->signal" /></td>
                                <td class="text-end d-none d-md-table-cell">{{ $p->confidence_score !== null ? \App\Support\Fmt::pct($p->confidence_score, 0, false) : '-' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <p class="text-muted small mb-0"><i class="bi bi-clock-history me-1"></i> Harga penutupan terakhir: {{ \App\Support\Fmt::date($lastPriceDate) }}.
        Prediksi bersifat perkiraan, bukan jaminan.</p>
@endif
@endsection

@push('scripts')
@if ($stockCount > 0 && $chartStock)
<script>
(function () {
    var chart = null;
    var select = document.getElementById('chartSelect');
    function load(symbol) {
        fetch(select.dataset.url + '/' + encodeURIComponent(symbol) + '/prices?days=65', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (chart) { chart.destroy(); }
                chart = ssLine('priceChart', d.labels, [{
                    label: d.symbol, data: d.close, borderColor: '#14307a',
                    backgroundColor: 'rgba(20,48,122,.08)', fill: true, pointRadius: 0, tension: .25
                }], { plugins: { legend: { display: false } } });
            });
    }
    select.addEventListener('change', function () { load(select.value); });
    load(select.value);
})();
</script>
@endif
@endpush
