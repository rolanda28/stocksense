@extends('layouts.app')
@section('title', 'Sinyal Saham')

@section('content')
<div class="alert alert-info d-flex gap-2 py-2" role="alert">
    <i class="bi bi-info-circle-fill mt-1"></i>
    <div class="small">Saran Beli / Jual / Tahan adalah <strong>perkiraan</strong> dari pola harga historis, bukan jaminan dan bukan nasihat investasi.
        Anda berlatih dengan uang virtual, jadi tidak ada risiko kerugian nyata.</div>
</div>

<div class="card ss-card mb-3">
    <div class="card-body d-flex flex-wrap gap-2 align-items-center">
        <span class="text-muted me-2">Tampilkan:</span>
        <a href="{{ route('predictions.index') }}" class="btn btn-sm {{ $filter ? 'btn-outline-secondary' : 'btn-ss' }}">Semua</a>
        @foreach (['Beli' => 'success', 'Jual' => 'danger', 'Tahan' => 'warning'] as $s => $c)
            <a href="{{ route('predictions.index', ['signal' => $s]) }}" class="btn btn-sm {{ $filter === $s ? 'btn-' . $c : 'btn-outline-' . $c }}">{{ $s }}</a>
        @endforeach
    </div>
</div>

<div class="card ss-card mb-3">
    <div class="card-body p-0">
        @if ($rows->isEmpty())
            <div class="p-5 text-center text-muted">
                <i class="bi bi-lightning display-5"></i>
                <p class="mt-2 mb-0">Belum ada saran{{ $filter ? " dengan sinyal {$filter}" : '' }}.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover ss-table mb-0">
                    <thead><tr>
                        <th>Saham</th>
                        <th class="text-end">Harga</th>
                        @foreach ($horizons as $h) <th class="text-end">{{ $h }} hari</th> @endforeach
                        <th>Saran</th>
                        <th class="text-end">Ketepatan historis</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($rows as $p)
                        <tr>
                            <td>
                                <a class="ss-symbol" href="{{ route('stocks.show', $p->stock) }}">{{ $p->stock->symbol }}</a>
                                <div class="small text-muted d-none d-md-block">{{ $p->stock->company_name }}</div>
                            </td>
                            <td class="text-end">{{ \App\Support\Fmt::num($p->base_price) }}</td>
                            @foreach ($horizons as $h)
                                @php($x = $byHorizon[$h][$p->stock_id] ?? null)
                                <td class="text-end {{ $x && $x->predicted_return >= 0 ? 'text-up' : 'text-down' }}">
                                    {{ $x ? \App\Support\Fmt::pct($x->predicted_return * 100, 1) : '-' }}
                                </td>
                            @endforeach
                            <td><x-signal-badge :signal="$p->signal" /></td>
                            <td class="text-end">{{ $p->confidence_score !== null ? \App\Support\Fmt::pct($p->confidence_score, 0, false) : '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="card ss-card">
    <div class="card-header">Bagaimana saran ditentukan?</div>
    <div class="card-body small">
        <ul class="ps-3">
            @foreach ($rules as $rule) <li class="mb-1">{{ $rule }}</li> @endforeach
        </ul>
        <p class="mb-0 text-muted"><strong>Ketepatan historis</strong> adalah persentase hari saat arah naik/turun yang diperkirakan ternyata benar
            pada pengujian {{ config('stocksense.test_days') }} hari bursa terakhir (±3 bulan). Angka ini bukan peluang untung. Kolom persen
            menunjukkan perkiraan perubahan harga pada jangka waktu tersebut.</p>
    </div>
</div>
@endsection
