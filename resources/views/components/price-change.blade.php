@props(['change' => null, 'pct' => null])
@if ($change === null)
    <span class="text-muted">-</span>
@else
    <span class="{{ $change >= 0 ? 'text-up' : 'text-down' }} fw-semibold">
        <i class="bi bi-caret-{{ $change >= 0 ? 'up' : 'down' }}-fill"></i>
        {{ \App\Support\Fmt::num(abs($change)) }}
        <small>({{ \App\Support\Fmt::pct($pct) }})</small>
    </span>
@endif
