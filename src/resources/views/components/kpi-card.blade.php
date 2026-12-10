@props([
    'label',
    'value',
    'hint' => null,
    'variant' => 'primary',
    'icon' => null,
    'negative' => false,
])

@php
    $variants = ['primary', 'success', 'danger', 'warning'];
    $accent = in_array($variant, $variants, true) ? $variant : 'primary';
    $classes = 'card kpi-card kpi-card--'.$accent.($negative ? ' kpi-card--negative' : '');
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    <div class="card-body">
        <div class="d-flex align-items-start justify-content-between gap-3">
            <div class="min-w-0">
                <p class="kpi-card__label">{{ $label }}</p>
                <p class="kpi-card__value tabular-nums {{ $negative ? 'text-danger' : '' }}">{{ $value }}</p>
            </div>

            @if ($icon)
                <span class="kpi-card__icon" aria-hidden="true">
                    <i class="bi {{ $icon }}"></i>
                </span>
            @endif
        </div>

        @if ($hint)
            <p class="kpi-card__hint">{{ $hint }}</p>
        @endif

        @if ($negative)
            <p class="small text-danger mt-2 mb-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>
                Saldo kas saat ini negatif
            </p>
        @endif

        {{ $slot }}
    </div>
</div>
