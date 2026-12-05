@props(['source' => null])
@if ($source)
    @if ($source === config('stocksense.demo_label'))
        <span class="ss-demo-pill" title="Data sintetis, bukan harga pasar"><i class="bi bi-flask"></i> {{ $source }}</span>
    @else
        <span class="badge text-bg-light border text-muted">{{ $source }}</span>
    @endif
@endif
