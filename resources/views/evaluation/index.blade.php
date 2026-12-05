@extends('layouts.app')
@section('title', 'Akurasi Prediksi')

@section('content')
@if ($version === '' || $summary->isEmpty())
    <div class="card ss-card text-center p-5 text-muted">
        <i class="bi bi-clipboard-data display-5"></i>
        <p class="mt-2 mb-0">Belum ada hasil evaluasi. Jalankan <code>php artisan stocksense:predict</code> terlebih dahulu.</p>
    </div>
@else
    @php($reached = $overall['accuracy'] !== null && $overall['accuracy'] >= $target)
    <div class="card ss-card mb-3">
        <div class="card-body">
            <div class="row align-items-center g-3">
                <div class="col-md-8">
                    <div class="text-muted small">Seberapa sering arah harga (naik/turun) berhasil ditebak?</div>
                    <div class="display-5 fw-bold {{ $reached ? 'text-up' : 'text-dark' }}">{{ \App\Support\Fmt::pct($overall['accuracy'], 0, false) }}</div>
                    <div class="small text-muted">
                        dari {{ \App\Support\Fmt::num($overall['n']) }} hari pengujian pada {{ $overall['stocks'] }} saham, {{ $testDays }} hari bursa terakhir (±3 bulan).
                        Pembanding sederhana (mengikuti tren 5 hari terakhir): {{ \App\Support\Fmt::pct($overall['baseline_accuracy'], 0, false) }}.
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="small mb-1">Target aplikasi: {{ \App\Support\Fmt::num($target, 0) }}%</div>
                    <div class="progress" role="progressbar" aria-label="Ketepatan arah" style="height:12px">
                        <div class="progress-bar {{ $reached ? 'bg-success' : 'bg-warning' }}" style="width: {{ min(100, max(0, $overall['accuracy'])) }}%"></div>
                    </div>
                    <div class="small mt-1 {{ $reached ? 'text-up' : 'text-muted' }}">
                        {{ $reached ? 'Target tercapai pada data ini.' : 'Target belum tercapai — angka ditampilkan apa adanya.' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('partials.demo-banner', ['sources' => \App\Models\HistoricalPrice::query()->distinct()->pluck('data_source')])

    <form method="GET" action="{{ route('evaluation.index') }}" class="card ss-card mb-3">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Saham</label>
                <select name="symbol" class="form-select" onchange="this.form.submit()">
                    @foreach ($summary as $row)
                        <option value="{{ $row['stock']->symbol }}" @selected($selected && $row['stock']->id === $selected->id)>{{ $row['stock']->symbol }} — {{ $row['stock']->company_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Jangka waktu prediksi</label>
                <select name="horizon" class="form-select" onchange="this.form.submit()">
                    @foreach ($horizons as $h) <option value="{{ $h }}" @selected($h === $horizon)>{{ $h }} hari ke depan</option> @endforeach
                </select>
            </div>
            <input type="hidden" name="model" value="{{ $version }}">
        </div>
    </form>

    @if ($selected && $metrics)
        <div class="row g-3 mb-3">
            @foreach ([
                ['Ketepatan arah', \App\Support\Fmt::pct($metrics['directional_accuracy'], 0, false), 'bi-bullseye', 'Directional accuracy'],
                ['Selisih rata-rata', \App\Support\Fmt::rp($metrics['mae']), 'bi-rulers', 'MAE'],
                ['Selisih (kesalahan besar lebih dihitung)', \App\Support\Fmt::rp($metrics['rmse']), 'bi-activity', 'RMSE'],
                ['Hari yang diuji', \App\Support\Fmt::num($metrics['n']), 'bi-calendar-check', 'Jumlah data uji'],
            ] as [$label, $value, $icon, $tech])
                <div class="col-6 col-xl-3">
                    <div class="card ss-card h-100"><div class="card-body d-flex align-items-center gap-3">
                        <span class="ss-stat-icon bg-primary-subtle text-primary"><i class="bi {{ $icon }}"></i></span>
                        <div>
                            <div class="ss-stat-label">{{ $label }}</div>
                            <div class="ss-stat-value" style="font-size:1.1rem">{{ $value }}</div>
                            <div class="small text-muted">{{ $tech }}</div>
                        </div>
                    </div></div>
                </div>
            @endforeach
        </div>

        <div class="card ss-card mb-3">
            <div class="card-header">Harga sebenarnya vs perkiraan — {{ $selected->symbol }} ({{ $horizon }} hari)</div>
            <div class="card-body"><div class="ss-chart"><canvas id="evalChart"></canvas></div></div>
        </div>
    @endif

    <div class="card ss-card mb-3">
        <div class="card-header">Ketepatan tiap saham ({{ $horizon }} hari ke depan)</div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover ss-table mb-0">
                <thead><tr><th>Saham</th><th class="text-end">Ketepatan arah</th><th class="text-end">Pembanding sederhana</th><th class="text-end">Hari diuji</th></tr></thead>
                <tbody>
                @foreach ($summary as $row)
                    <tr>
                        <td><a class="ss-symbol" href="{{ route('evaluation.index', ['model' => $version, 'horizon' => $horizon, 'symbol' => $row['stock']->symbol]) }}">{{ $row['stock']->symbol }}</a></td>
                        <td class="text-end fw-semibold">{{ \App\Support\Fmt::pct($row['accuracy'], 0, false) }}</td>
                        <td class="text-end text-muted">{{ \App\Support\Fmt::pct($row['baseline_accuracy'], 0, false) }}</td>
                        <td class="text-end">{{ $row['n'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div></div>
    </div>
@endif
@endsection

@push('scripts')
@if ($selected && $metrics && $evals->isNotEmpty())
<script>
ssLine('evalChart', @json($evals->map(fn ($e) => $e->evaluation_date->format('d/m/y'))->values()),
[
    { label: 'Harga sebenarnya', data: @json($evals->pluck('actual_price')->values()), borderColor: '#14307a', pointRadius: 2, tension: .2 },
    { label: 'Perkiraan model', data: @json($evals->pluck('predicted_price')->values()), borderColor: '#f59e0b', borderDash: [6, 4], pointRadius: 2, tension: .2 }
]);
</script>
@endif
@endpush
