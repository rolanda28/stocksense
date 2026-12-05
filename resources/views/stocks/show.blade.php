@extends('layouts.app')
@section('title', $stock->symbol . ' — ' . $stock->company_name)

@section('content')
<div class="card ss-card mb-3">
    <div class="card-body">
        <div class="row g-3 align-items-center">
            <div class="col-lg-6">
                <h4 class="fw-bold mb-0">{{ $stock->symbol }}
                    @if ($latest && $latest->isDemo()) <x-data-label :source="$latest->data_source" /> @endif
                </h4>
                <div class="text-muted">{{ $stock->company_name }} @if ($stock->sector) · {{ $stock->sector }} @endif</div>
            </div>
            <div class="col-lg-3">
                @if ($latest)
                    <div class="ss-stat-label">Harga terakhir / lembar</div>
                    <div class="ss-stat-value">{{ \App\Support\Fmt::rp($latest->close) }}</div>
                    <x-price-change :change="$change['change'] ?? null" :pct="$change['pct'] ?? null" />
                @else
                    <div class="text-muted">Belum ada data harga.</div>
                @endif
            </div>
            <div class="col-lg-3 d-flex flex-wrap gap-2 justify-content-lg-end">
                @if ($inWatchlist)
                    <form method="POST" action="{{ route('watchlist.destroy', $stock) }}">@csrf @method('DELETE')
                        <button class="btn btn-warning"><i class="bi bi-star-fill"></i> Favorit</button></form>
                @else
                    <form method="POST" action="{{ route('watchlist.store') }}">@csrf
                        <input type="hidden" name="stock_id" value="{{ $stock->id }}">
                        <button class="btn btn-outline-warning"><i class="bi bi-star"></i> Favoritkan</button></form>
                @endif
                @if ($latest)
                    <a href="{{ route('portfolio.index', ['stock' => $stock->symbol]) }}" class="btn btn-ss"><i class="bi bi-cart-plus"></i> Beli (simulasi)</a>
                @endif
            </div>
        </div>
    </div>
</div>

@if (!$latest)
    <div class="card ss-card text-center p-5 text-muted">
        <i class="bi bi-inbox display-5"></i>
        <p class="mt-2 mb-0">Belum ada data harga historis untuk {{ $stock->symbol }}.
            Ambil data dengan <code>php artisan stocksense:fetch --symbol={{ $stock->symbol }}</code>.</p>
    </div>
@else
    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card ss-card h-100">
                <div class="card-header">Harga &amp; perkiraan ke depan</div>
                <div class="card-body"><div class="ss-chart"><canvas id="stockChart"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card ss-card h-100">
                <div class="card-header">Saran untuk {{ config('stocksense.primary_horizon') }} hari ke depan</div>
                <div class="card-body">
                    @if ($primary)
                        <div class="text-center mb-3">
                            <div class="fs-3"><x-signal-badge :signal="$primary->signal" /></div>
                        </div>
                        <p class="mb-2">{{ $primary->humanSummary() }}</p>
                        <p class="small text-muted mb-3">{{ $primary->signalReason() }}</p>
                        <div class="d-flex justify-content-between small border-top pt-2">
                            <span class="text-muted">Ketepatan arah pada pengujian 3 bulan terakhir</span>
                            <strong>{{ $primary->confidence_score !== null ? \App\Support\Fmt::pct($primary->confidence_score, 0, false) : '-' }}</strong>
                        </div>
                    @else
                        <div class="text-muted text-center py-4">Belum ada prediksi untuk saham ini.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card ss-card h-100">
                <div class="card-header">Perkiraan harga</div>
                <div class="card-body p-0">
                    @if ($predictions->isEmpty())
                        <div class="p-4 text-center text-muted">Belum ada prediksi tersimpan.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table ss-table mb-0">
                                <thead><tr><th>Jangka waktu</th><th class="text-end">Perkiraan harga</th><th class="text-end">Perubahan</th><th>Saran</th></tr></thead>
                                <tbody>
                                @foreach ($predictions as $p)
                                    <tr>
                                        <td>{{ $p->horizon_days }} hari</td>
                                        <td class="text-end">{{ \App\Support\Fmt::rp($p->predicted_price) }}</td>
                                        <td class="text-end {{ $p->predicted_return >= 0 ? 'text-up' : 'text-down' }}">
                                            <i class="bi bi-caret-{{ $p->predicted_return >= 0 ? 'up' : 'down' }}-fill"></i>
                                            {{ \App\Support\Fmt::pct($p->predicted_return * 100, 1) }}
                                        </td>
                                        <td><x-signal-badge :signal="$p->signal" /></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card ss-card h-100">
                <div class="card-header">Harga terakhir</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm ss-table mb-0">
                            <thead><tr><th>Tanggal</th><th class="text-end">Penutupan</th><th class="text-end">Tertinggi</th><th class="text-end">Terendah</th></tr></thead>
                            <tbody>
                            @foreach ($recent as $r)
                                <tr>
                                    <td>{{ \App\Support\Fmt::date($r->trading_date) }}</td>
                                    <td class="text-end fw-semibold">{{ \App\Support\Fmt::num($r->close) }}</td>
                                    <td class="text-end">{{ \App\Support\Fmt::num($r->high) }}</td>
                                    <td class="text-end">{{ \App\Support\Fmt::num($r->low) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <p class="small text-muted mt-3 mb-0">
        Sumber data: {{ $latest->data_source === config('stocksense.demo_label') ? 'data contoh (simulasi)' : $latest->data_source }}.
        Perkiraan dihitung dari pola harga historis dan tidak menjamin hasil.
        <a data-bs-toggle="collapse" href="#howSignal" role="button" aria-expanded="false" aria-controls="howSignal">Bagaimana saran ditentukan?</a>
    </p>
    <div class="collapse mt-2" id="howSignal">
        <div class="card ss-card"><div class="card-body small">
            <ul class="ps-3 mb-2">@foreach ($rules as $rule) <li class="mb-1">{{ $rule }}</li> @endforeach</ul>
            <p class="mb-0 text-muted"><strong>Ketepatan arah</strong> = persentase hari saat arah naik/turun yang diperkirakan ternyata benar pada pengujian 3 bulan terakhir. Ini bukan peluang untung.</p>
        </div></div>
    </div>
@endif
@endsection

@push('scripts')
@if ($latest)
<script>
ssLine('stockChart', @json($labels), [
    { label: 'Harga penutupan', data: @json($actual), borderColor: '#14307a', backgroundColor: 'rgba(20,48,122,.08)', fill: true, pointRadius: 0, tension: .2 },
    { label: 'Perkiraan', data: @json($forecast), borderColor: '#f59e0b', borderDash: [6, 4], pointRadius: 4, pointBackgroundColor: '#f59e0b', spanGaps: true }
]);
</script>
@endif
@endpush
