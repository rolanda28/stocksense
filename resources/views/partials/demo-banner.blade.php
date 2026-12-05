@php($demo = config('stocksense.demo_label'))
@if (isset($sources) && collect($sources)->contains($demo))
    <div class="alert alert-warning d-flex gap-2 align-items-start py-2" role="alert">
        <i class="bi bi-info-circle-fill mt-1"></i>
        <div class="small">
            <strong>Data contoh.</strong> Harga di aplikasi ini masih data simulasi untuk uji coba, bukan harga pasar yang sebenarnya.
        </div>
    </div>
@endif
