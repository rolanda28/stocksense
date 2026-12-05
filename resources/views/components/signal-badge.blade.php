@props(['signal' => null])
@php
    $colors = ['Beli' => 'success', 'Jual' => 'danger', 'Tahan' => 'warning'];
    $icons = ['Beli' => 'arrow-up-circle', 'Jual' => 'arrow-down-circle', 'Tahan' => 'pause-circle'];
@endphp
@if ($signal)
    <span class="badge text-bg-{{ $colors[$signal] ?? 'secondary' }} ss-badge">
        <i class="bi bi-{{ $icons[$signal] ?? 'dash-circle' }} me-1"></i>{{ $signal }}
    </span>
@else
    <span class="badge text-bg-light border text-muted">Belum ada</span>
@endif
