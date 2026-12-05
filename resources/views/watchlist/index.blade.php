@extends('layouts.app')
@section('title', 'Watchlist')

@section('content')
<div class="card ss-card">
    <div class="card-body p-0">
        @if ($stocks->isEmpty())
            <div class="p-5 text-center text-muted">
                <i class="bi bi-star display-5"></i>
                <p class="mt-2">Watchlist Anda masih kosong. Tandai saham favorit agar mudah dipantau.</p>
                <a href="{{ route('stocks.index') }}" class="btn btn-ss">Cari saham</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover ss-table mb-0">
                    <thead><tr><th>Saham</th><th class="text-end">Harga / lembar</th><th class="text-end">Hari ini</th><th>Saran</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                    @foreach ($stocks as $stock)
                        @php($ch = $stock->priceChange())
                        <tr>
                            <td><a class="ss-symbol" href="{{ route('stocks.show', $stock) }}">{{ $stock->symbol }}</a>
                                <div class="small text-muted">{{ $stock->company_name }}</div></td>
                            <td class="text-end">{{ $stock->latestPrice() ? \App\Support\Fmt::rp($stock->latestPrice()->close) : '-' }}</td>
                            <td class="text-end"><x-price-change :change="$ch['change'] ?? null" :pct="$ch['pct'] ?? null" /></td>
                            <td><x-signal-badge :signal="$stock->latestPrediction()?->signal" /></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('stocks.show', $stock) }}" class="btn btn-sm btn-outline-primary">Lihat</a>
                                <form method="POST" action="{{ route('watchlist.destroy', $stock) }}" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus dari watchlist" aria-label="Hapus dari watchlist"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
