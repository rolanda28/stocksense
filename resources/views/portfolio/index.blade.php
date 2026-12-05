@extends('layouts.app')
@section('title', 'Portofolio Simulasi')

@section('content')
<div class="alert alert-info d-flex gap-2 py-2" role="alert">
    <i class="bi bi-info-circle-fill mt-1"></i>
    <div class="small">Mode belajar: semua transaksi memakai <strong>uang virtual</strong> dan tidak dikirim ke broker.
        Harga transaksi mengikuti harga penutupan terakhir. 1 lot = {{ $lotSize }} lembar.</div>
</div>

@php($totalPl = $summary['unrealized_pl'] + $summary['realized_pl'])
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="card ss-card h-100"><div class="card-body">
        <div class="ss-stat-label">Total portofolio</div>
        <div class="ss-stat-value">{{ \App\Support\Fmt::rp($summary['total_value']) }}</div>
        <div class="small {{ $summary['total_pl'] >= 0 ? 'text-up' : 'text-down' }}">{{ \App\Support\Fmt::pct($summary['total_pl_pct']) }} dari modal awal</div>
    </div></div></div>
    <div class="col-6 col-xl-3"><div class="card ss-card h-100"><div class="card-body">
        <div class="ss-stat-label">Saldo kas</div>
        <div class="ss-stat-value">{{ \App\Support\Fmt::rp($summary['cash']) }}</div>
    </div></div></div>
    <div class="col-6 col-xl-3"><div class="card ss-card h-100"><div class="card-body">
        <div class="ss-stat-label">Nilai saham dimiliki</div>
        <div class="ss-stat-value">{{ \App\Support\Fmt::rp($summary['market_value']) }}</div>
    </div></div></div>
    <div class="col-6 col-xl-3"><div class="card ss-card h-100"><div class="card-body">
        <div class="ss-stat-label">Untung / rugi</div>
        <div class="ss-stat-value {{ $totalPl >= 0 ? 'text-up' : 'text-down' }}">{{ \App\Support\Fmt::rp($totalPl) }}</div>
        <div class="small text-muted">belum terjual {{ \App\Support\Fmt::rp($summary['unrealized_pl']) }} · sudah terjual {{ \App\Support\Fmt::rp($summary['realized_pl']) }}</div>
    </div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="card ss-card h-100">
            <div class="card-header"><i class="bi bi-cart-plus me-1"></i> Beli saham</div>
            <div class="card-body">
                <form method="POST" action="{{ route('portfolio.buy') }}" id="buyForm">
                    @csrf
                    <div class="mb-3">
                        <label for="stock_id" class="form-label">Pilih saham</label>
                        <select id="stock_id" name="stock_id" class="form-select" required>
                            <option value="">— pilih saham —</option>
                            @foreach ($stocks as $s)
                                @php($lp = $s->latestPrice())
                                <option value="{{ $s->id }}" data-price="{{ $lp?->close }}" @selected((int) old('stock_id', $selectedId) === $s->id) @disabled(!$lp)>
                                    {{ $s->symbol }} — {{ $s->company_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="lots" class="form-label">Jumlah lot</label>
                        <input type="number" min="1" step="1" id="lots" name="lots" value="{{ old('lots', 1) }}" class="form-control" required>
                    </div>
                    <div class="rounded-3 bg-light p-3 small mb-3" id="buyInfo">
                        <div class="d-flex justify-content-between"><span class="text-muted">Harga per lembar</span><span id="infoPrice">-</span></div>
                        <div class="d-flex justify-content-between"><span class="text-muted">Harga per lot</span><span id="infoLot">-</span></div>
                        <div class="d-flex justify-content-between fw-semibold border-top mt-2 pt-2"><span>Perkiraan total</span><span id="infoTotal">-</span></div>
                        <div class="d-flex justify-content-between text-muted mt-1"><span>Maksimal bisa dibeli</span><span id="infoMax">-</span></div>
                    </div>
                    <button type="submit" class="btn btn-success w-100"><i class="bi bi-arrow-up-circle"></i> Beli</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card ss-card h-100">
            <div class="card-header d-flex justify-content-between">
                <span>Transaksi terakhir</span>
                <a href="{{ route('portfolio.history') }}" class="small">Lihat semua</a>
            </div>
            <div class="card-body p-0">
                @if ($recent->isEmpty())
                    <div class="p-4 text-center text-muted">Belum ada transaksi. Pilih saham dan jumlah lot, lalu klik Beli.</div>
                @else
                    <div class="table-responsive"><table class="table table-sm ss-table mb-0">
                        <thead><tr><th>Saham</th><th>Jenis</th><th class="text-end">Jumlah</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        @foreach ($recent as $t)
                            <tr>
                                <td class="fw-semibold">{{ $t->stock->symbol }}
                                    <div class="small text-muted fw-normal">{{ $t->transaction_date->translatedFormat('d M, H:i') }}</div></td>
                                <td><span class="badge text-bg-{{ $t->isBuy() ? 'success' : 'danger' }}">{{ $t->isBuy() ? 'BELI' : 'JUAL' }}</span></td>
                                <td class="text-end">{{ \App\Support\Fmt::lot($t->quantity) }} lot</td>
                                <td class="text-end">{{ \App\Support\Fmt::rp($t->total_amount) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card ss-card">
    <div class="card-header">Kepemilikan saham</div>
    <div class="card-body p-0">
        @if (count($summary['rows']) === 0)
            <div class="p-4 text-center text-muted">Anda belum memiliki saham. Beli saham pertama Anda di atas.</div>
        @else
            <div class="table-responsive"><table class="table table-hover ss-table mb-0">
                <thead><tr><th>Saham</th><th class="text-end">Jumlah</th><th class="text-end">Harga beli rata-rata</th><th class="text-end">Harga sekarang</th><th class="text-end">Nilai</th><th class="text-end">Untung / rugi</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                @foreach ($summary['rows'] as $row)
                    @php($h = $row['holding'])
                    <tr>
                        <td><a class="ss-symbol" href="{{ route('stocks.show', $h->stock) }}">{{ $h->stock->symbol }}</a></td>
                        <td class="text-end">{{ \App\Support\Fmt::lot($h->quantity) }} lot</td>
                        <td class="text-end">{{ \App\Support\Fmt::num($h->average_buy_price) }}</td>
                        <td class="text-end">{{ \App\Support\Fmt::num($row['price']) }}</td>
                        <td class="text-end">{{ \App\Support\Fmt::rp($row['market_value']) }}</td>
                        <td class="text-end {{ $row['unrealized'] >= 0 ? 'text-up' : 'text-down' }}">
                            {{ \App\Support\Fmt::rp($row['unrealized']) }}<div class="small">{{ \App\Support\Fmt::pct($row['unrealized_pct']) }}</div>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger js-sell"
                                data-stock-id="{{ $h->stock_id }}" data-symbol="{{ $h->stock->symbol }}"
                                data-max-lot="{{ intdiv($h->quantity, $lotSize) }}" data-price="{{ $row['price'] }}">Jual</button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
</div>

<div class="modal fade" id="sellModal" tabindex="-1" aria-labelledby="sellTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('portfolio.sell') }}" class="modal-content">
            @csrf
            <input type="hidden" name="stock_id" id="sellStockId">
            <div class="modal-header">
                <h5 class="modal-title" id="sellTitle">Jual saham</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <label for="sellLots" class="form-label">Jumlah lot yang dijual <span class="text-muted small">(punya <span id="sellMax">0</span> lot)</span></label>
                <input type="number" min="1" step="1" id="sellLots" name="lots" class="form-control" required>
                <div class="rounded-3 bg-light p-3 small mt-3">
                    <div class="d-flex justify-content-between"><span class="text-muted">Harga per lembar</span><span id="sellPrice">-</span></div>
                    <div class="d-flex justify-content-between fw-semibold border-top mt-2 pt-2"><span>Perkiraan diterima</span><span id="sellTotal">-</span></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Jual</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var lotSize = @json($lotSize), cash = @json($summary['cash']);
    var rp = function (v) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(v)); };

    var sel = document.getElementById('stock_id'), lots = document.getElementById('lots');
    function updateBuy() {
        var opt = sel.options[sel.selectedIndex];
        var price = opt ? parseFloat(opt.dataset.price || 0) : 0;
        var n = parseInt(lots.value || 0, 10) || 0;
        var perLot = price * lotSize;
        document.getElementById('infoPrice').textContent = price ? rp(price) : '-';
        document.getElementById('infoLot').textContent = price ? rp(perLot) : '-';
        document.getElementById('infoTotal').textContent = price ? rp(perLot * n) : '-';
        document.getElementById('infoMax').textContent = price ? Math.floor(cash / perLot) + ' lot' : '-';
    }
    sel.addEventListener('change', updateBuy);
    lots.addEventListener('input', updateBuy);
    updateBuy();

    var modalEl = document.getElementById('sellModal'), sellLots = document.getElementById('sellLots'), sellPrice = 0;
    function updateSell() {
        var n = parseInt(sellLots.value || 0, 10) || 0;
        document.getElementById('sellTotal').textContent = rp(sellPrice * lotSize * n);
    }
    document.querySelectorAll('.js-sell').forEach(function (btn) {
        btn.addEventListener('click', function () {
            sellPrice = parseFloat(btn.dataset.price);
            document.getElementById('sellStockId').value = btn.dataset.stockId;
            document.getElementById('sellTitle').textContent = 'Jual ' + btn.dataset.symbol;
            document.getElementById('sellMax').textContent = btn.dataset.maxLot;
            document.getElementById('sellPrice').textContent = rp(sellPrice);
            sellLots.max = btn.dataset.maxLot;
            sellLots.value = btn.dataset.maxLot;
            updateSell();
            new bootstrap.Modal(modalEl).show();
        });
    });
    sellLots.addEventListener('input', updateSell);
})();
</script>
@endpush
