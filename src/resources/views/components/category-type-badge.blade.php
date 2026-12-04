@props(['type'])

@php
    $badges = [
        'pemasukan' => [
            'label' => 'Pemasukan',
            'icon' => 'bi-arrow-down-left-circle',
            'class' => 'badge-type--income',
        ],
        'pengeluaran' => [
            'label' => 'Pengeluaran',
            'icon' => 'bi-arrow-up-right-circle',
            'class' => 'badge-type--expense',
        ],
    ];

    $badge = $badges[$type] ?? [
        'label' => ucfirst(str_replace('_', ' ', (string) $type)),
        'icon' => 'bi-question-circle',
        'class' => 'badge-type--income',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'badge-type '.$badge['class']]) }}>
    <i class="bi {{ $badge['icon'] }}" aria-hidden="true"></i>
    <span>{{ $badge['label'] }}</span>
</span>
