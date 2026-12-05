@extends('layouts.app')
@section('title', 'Daftar Saham')

@section('content')
@include('partials.demo-banner')

<div class="card ss-card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('stocks.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label small text-muted mb-1">Cari saham</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="q" name="q" value="{{ $q }}" class="form-control" placeholder="Kode atau nama perusahaan, mis. BBCA / Telkom">
                </div>
            </div>
            <div class="col-md-3">
                <label for="sector" class="form-label small text-muted mb-1">Sektor</label>
                <select id="sector" name="sector" class="form-select">
                    <option value="">Semua sektor</option>
                    @foreach ($sectors as $s)
                        <option value="{{ $s }}" @selected($sector === $s)>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-ss flex-fill" type="submit">Cari</button>
                <a class="btn btn-outline-secondary" href="{{ route('stocks.index') }}">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card ss-card">
    <div class="card-body p-0">
        @if ($stocks->isEmpty())
            <div class="p-5 text-center text-muted">
                <i class="bi bi-inbox display-5"></i>
                <p class="mt-2 mb-0">Saham tidak ditemukan{{ $q !== '' ? " untuk \"{$q}\"" : '' }}.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover ss-table mb-0">
                    <thead><tr>
                        <th>Saham</th>
                        <th class="text-end">Harga / lembar</th>
                        <th class="text-end">Hari ini</th>
                        <th>Saran</th>
                        <th class="text-end">Aksi</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($stocks as $stock)
                        @php($latest = $stock->latestPrice())
                        @php($ch = $stock->priceChange())
                        <tr>
                            <td>
                                <a class="ss-symbol" href="{{ route('stocks.show', $stock) }}">{{ $stock->symbol }}</a>
                                <div class="small text-muted">{{ $stock->company_name }}</div>
                            </td>
                            <td class="text-end">{{ $latest ? \App\Support\Fmt::rp($latest->close) : '-' }}</td>
                            <td class="text-end"><x-price-change :change="$ch['change'] ?? null" :pct="$ch['pct'] ?? null" /></td>
                            <td><x-signal-badge :signal="$stock->latestPrediction()?->signal" /></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('stocks.show', $stock) }}" class="btn btn-sm btn-outline-primary">Lihat</a>
                                @if (in_array($stock->id, $watchedIds, true))
                                    <form method="POST" action="{{ route('watchlist.destroy', $stock) }}" class="d-inline">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-warning" title="Hapus dari watchlist" aria-label="Hapus dari watchlist"><i class="bi bi-star-fill"></i></button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('watchlist.store') }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="stock_id" value="{{ $stock->id }}">
                                        <button class="btn btn-sm btn-outline-warning" title="Tambah ke watchlist" aria-label="Tambah ke watchlist"><i class="bi bi-star"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small text-muted">Harga penutupan terakhir: {{ \App\Support\Fmt::date($lastDate) }}</span>
                {{ $stocks->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
