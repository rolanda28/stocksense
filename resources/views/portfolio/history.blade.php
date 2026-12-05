@extends('layouts.app')
@section('title', 'Riwayat Transaksi')

@section('content')
<div class="card ss-card">
    <div class="card-body p-0">
        @if ($transactions->isEmpty())
            <div class="p-5 text-center text-muted">
                <i class="bi bi-clock-history display-5"></i>
                <p class="mt-2">Belum ada transaksi. Yuk coba beli saham pertama Anda.</p>
                <a href="{{ route('portfolio.index') }}" class="btn btn-ss">Mulai berlatih</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover ss-table mb-0">
                    <thead><tr><th>Waktu</th><th>Saham</th><th>Jenis</th><th class="text-end">Jumlah</th><th class="text-end">Harga / lembar</th><th class="text-end">Total</th><th class="text-end">Untung/Rugi</th></tr></thead>
                    <tbody>
                    @foreach ($transactions as $t)
                        <tr>
                            <td class="text-nowrap">{{ $t->transaction_date->translatedFormat('d M Y, H:i') }}</td>
                            <td class="fw-semibold">{{ $t->stock->symbol }}</td>
                            <td><span class="badge text-bg-{{ $t->isBuy() ? 'success' : 'danger' }}">{{ $t->isBuy() ? 'BELI' : 'JUAL' }}</span></td>
                            <td class="text-end">{{ \App\Support\Fmt::lot($t->quantity) }} lot</td>
                            <td class="text-end">{{ \App\Support\Fmt::num($t->price) }}</td>
                            <td class="text-end">{{ \App\Support\Fmt::rp($t->total_amount) }}</td>
                            <td class="text-end {{ $t->realized_pl === null ? '' : ($t->realized_pl >= 0 ? 'text-up' : 'text-down') }}">
                                {{ $t->realized_pl === null ? '-' : \App\Support\Fmt::rp($t->realized_pl) }}
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $transactions->links() }}</div>
        @endif
    </div>
</div>
@endsection
