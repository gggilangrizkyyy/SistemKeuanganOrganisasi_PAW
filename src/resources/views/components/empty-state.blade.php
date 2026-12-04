@props([
    'icon' => 'bi-inbox',
    'title' => 'Belum ada data',
    'message' => null,
])

<div {{ $attributes->merge(['class' => 'empty-state']) }} role="status">
    <i class="bi {{ $icon }}" aria-hidden="true"></i>
    <p class="fw-semibold mb-1">{{ $title }}</p>

    @if ($message)
        <p class="small mb-3">{{ $message }}</p>
    @endif

    {{ $slot }}
</div>
